<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Services\PublicContentService;
use App\Services\PublicSiteSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class PublicContentController extends Controller
{
    private function guard(Request $request):void
    {
        abort_unless($request->user()?->role==='superadmin' && $request->user()?->status==='active',403);
        abort_if(config('pilot.mode'),403);
        abort_unless(Schema::hasTable('site_settings'),503);
    }
    public function index(Request $request,PublicContentService $service)
    {
        $this->guard($request);
        $area=$request->query('area','faq');abort_unless(is_string($area)&&isset(PublicContentService::AREAS[$area]),404);
        $raw=$service->raw($area);$rows=$service->rowsFromRaw($area,$raw);
        $settings=app(PublicSiteSettings::class);$channels=$area==='contact'?$settings->channelSnapshot():null;
        return view('admin.public-content.index',['channels'=>$channels,'channelVersion'=>$channels?$settings->channelVersion($channels):null,'channelNames'=>PublicSiteSettings::CHANNELS,'previewFaq'=>$area==='contact'?$service->rows('faq'):[],'previewChannels'=>$area==='about'?$settings->publicChannelValues():[],'areas'=>PublicContentService::AREAS,'area'=>$area,'rows'=>$rows,'editable'=>$service->editable($area),'version'=>$service->version($area,$raw),'limit'=>PublicContentService::MAX_ROWS]);
    }
    public function update(Request $request,PublicContentService $service)
    {
        $this->guard($request);
        $withChannels=$request->has('channels')||$request->has('channels_version');
        if($withChannels && $request->input('area')!=='contact')throw ValidationException::withMessages(['rows'=>'Field tidak diizinkan.']);
        $allowed=['_token','_method','area','version','confirmed','rows'];
        if($withChannels)$allowed=array_merge($allowed,['channels','channels_version']);
        if(array_diff(array_keys($request->all()),$allowed))throw ValidationException::withMessages(['rows'=>'Field tidak diizinkan.']);
        $data=$request->validate(['area'=>['required','string','in:faq,about,contact,privacy,terms'],'version'=>['required','regex:/^[a-f0-9]{64}$/'],'confirmed'=>['required','accepted'],'rows'=>['present','array','max:31'],'rows.*'=>['array:heading,body,position,visible,remove'],'rows.*.heading'=>['nullable','string','max:180'],'rows.*.body'=>['nullable','string','max:12000'],'rows.*.position'=>['required','integer','min:1','max:100'],'rows.*.visible'=>['nullable','in:0,1'],'rows.*.remove'=>['nullable','in:1']]);
        $area=$data['area'];abort_unless($service->editable($area),409,'Dokumen yang berlaku atau tidak tersedia tidak dapat diubah.');
        $ordered=[];$sequence=0;
        foreach($data['rows'] as $row){
            if(($row['remove']??null)==='1'){abort_if($area==='contact',422);continue;}
            $heading=trim($row['heading']??'');$body=trim($row['body']??'');
            if($heading===''&&$body==='')continue;
            $paragraphs=array_values(array_filter(array_map('trim',preg_split('/\r\n|\r|\n/',$body)),fn($s)=>$s!==''));
            $ordered[]=['position'=>(int)$row['position'],'sequence'=>$sequence++,'row'=>['heading'=>$heading,'paragraphs'=>$paragraphs,'visible'=>$area==='faq'?($row['visible']??'1')==='1':true]];
        }
        usort($ordered,fn($a,$b)=>[$a['position'],$a['sequence']]<=>[$b['position'],$b['sequence']]);
        $rows=array_column($ordered,'row');
        if(!$service->validRows($area,$rows))throw ValidationException::withMessages(['rows'=>'Isi tidak valid atau terlalu panjang. Gunakan teks biasa tanpa HTML, judul dan isi lengkap, serta maksimal 30 bagian. Kontak memerlukan dua paragraf.']);
        $settings=app(PublicSiteSettings::class);$channelInput=null;$channelVersion=null;
        if($withChannels){
            $rules=['channels_version'=>['required','regex:/^[a-f0-9]{64}$/'],'channels'=>['required','array:'.implode(',',array_keys(PublicSiteSettings::CHANNELS))]];
            foreach(PublicSiteSettings::CHANNELS as $key=>$label){
                $rules['channels.'.$key]=['required','array:value,visible'];
                $rules['channels.'.$key.'.value']=['present','nullable','string','max:'.PublicSiteSettings::FIELDS[$key]['max']];
                $rules['channels.'.$key.'.visible']=['required','in:0,1'];
            }
            $input=$request->validate($rules);$channelVersion=$input['channels_version'];$channelInput=['values'=>[],'visibility'=>[]];
            foreach(PublicSiteSettings::CHANNELS as $key=>$label){
                $value=trim((string)($input['channels'][$key]['value']??''));
                if(!$settings->valid($key,$value))throw ValidationException::withMessages(['channels.'.$key.'.value'=>'Format '.$label.' tidak valid.']);
                $channelInput['values'][$key]=$key==='official_whatsapp_number'&&$value!==''?app(\App\Services\WhatsAppLinkService::class)->normalize($value):$value;
                $channelInput['visibility'][$key]=$value!==''&&(string)$input['channels'][$key]['visible']==='1';
            }
        }
        $actor=(int)$request->user()->id;
        DB::transaction(function()use($service,$area,$rows,$data,$actor,$settings,$channelInput,$channelVersion){
            DB::table('site_settings')->insertOrIgnore(['key'=>'__public_site_settings_mutex','value'=>'0','updated_at'=>now(),'created_at'=>now()]);
            abort_unless(DB::table('site_settings')->where('key','__public_site_settings_mutex')->lockForUpdate()->first(),500);
            abort_unless($service->editable($area),409);
            $raw=$service->raw($area);abort_unless(hash_equals($service->version($area,$raw),$data['version']),409,'Konten telah berubah. Muat ulang halaman.');
            $before=$service->rowsFromRaw($area,$raw);
            $channelChanged=false;
            if($channelInput!==null){
                $current=$settings->channelSnapshot();
                abort_unless(hash_equals($settings->channelVersion($current),$channelVersion),409,'Kanal berubah. Muat ulang halaman.');
                foreach($channelInput['values'] as $key=>$value){
                    if($current['values'][$key]===$value)continue;
                    DB::table('site_settings')->updateOrInsert(['key'=>$key],['value'=>$value,'updated_by'=>$actor,'updated_at'=>now()]);
                    AuditLog::query()->create(['actor_id'=>$actor,'action'=>'site_settings.updated','subject_type'=>'site_setting','subject_id'=>0,'before_summary'=>['key'=>$key,'value'=>$current['values'][$key]],'after_summary'=>['key'=>$key,'value'=>$value],'created_at'=>now()]);
                    $channelChanged=true;
                }
                if($current['visibility']!==$channelInput['visibility']){
                    DB::table('site_settings')->updateOrInsert(['key'=>PublicSiteSettings::CHANNEL_VISIBILITY_KEY],['value'=>json_encode($channelInput['visibility'],JSON_THROW_ON_ERROR),'updated_by'=>$actor,'updated_at'=>now()]);
                    AuditLog::query()->create(['actor_id'=>$actor,'action'=>'public_channels.visibility_updated','subject_type'=>'site_setting','subject_id'=>0,'before_summary'=>$current['visibility'],'after_summary'=>$channelInput['visibility'],'created_at'=>now()]);
                    $channelChanged=true;
                }
            }
            if($before===$rows){if($channelChanged)DB::table('site_settings')->where('key','__public_site_settings_mutex')->update(['value'=>(string)Str::uuid(),'updated_at'=>now()]);return;}
            $next=$service->encode($area,$rows);
            DB::table('site_settings')->updateOrInsert(['key'=>$service->key($area)],['value'=>$next,'updated_by'=>$actor,'updated_at'=>now()]);
            AuditLog::query()->create(['actor_id'=>$actor,'action'=>'public_content.updated','subject_type'=>'site_setting','subject_id'=>0,'before_summary'=>['area'=>$area,'sha256'=>hash('sha256',$service->encode($area,$before)),'count'=>count($before)],'after_summary'=>['area'=>$area,'sha256'=>hash('sha256',$next),'count'=>count($rows)],'created_at'=>now()]);
            DB::table('site_settings')->where('key','__public_site_settings_mutex')->update(['value'=>(string)Str::uuid(),'updated_at'=>now()]);
        },3);
        if($channelInput!==null)$settings->clearCache();
        return redirect()->route('admin.public-content.index',['area'=>$area])->with('success',$service->isLegal($area)?'Konten tersimpan dan langsung ditampilkan. Pengesahan legal tetap terpisah.':'Konten tersimpan. Perubahan tampil sesuai pengaturan.');
    }
}
