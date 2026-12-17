<?php
namespace App\Services;

use App\Models\{User,SupportFeedback,SupportFeedbackEvent,AuditLog};
use App\Support\PublicReference;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\{DB,Validator};
use Illuminate\Validation\ValidationException;

final class SupportFeedbackService
{
    public const CATEGORIES=['suggestion'=>'Saran dan ide pengembangan','technical'=>'Kendala teknis','content'=>'Kesalahan soal atau materi','experience'=>'Kritik dan pengalaman pengguna','other'=>'Lainnya'];
    public const AREAS=['account'=>'Akun','cat'=>'Tryout','qq'=>'Quiz Kilat','class'=>'Kelas','package'=>'Paket','other'=>'Lainnya'];
    public const STATUSES=['new'=>'Baru','reviewed'=>'Ditinjau','closed'=>'Ditutup'];
    public const EVENTS=['created'=>'Feedback diterima','status_changed'=>'Status diperbarui','internal_note'=>'Catatan internal'];
    public const NEXT=['new'=>['reviewed'],'reviewed'=>['closed'],'closed'=>[]];
    public const DECISIONS=['fixed'=>'Perbaikan dilakukan','backlog'=>'Dicatat ke backlog','no_action'=>'Tidak memerlukan tindakan tambahan'];
    public function scope(User $actor,bool $admin):Builder {
        $availability=app(SupportAvailability::class);
        abort_unless($admin?$availability->admin($actor):$availability->participant($actor),404);
        $q=SupportFeedback::query();
        if(!$admin)return $q->where('user_id',$actor->id);
        if($actor->role!=='superadmin')$q->where('restricted',false)->whereIn('category',['technical','content','suggestion','experience']);
        return $q;
    }
    public function find(User $actor,string $uuid):SupportFeedback {
        abort_unless(PublicReference::isUuid($uuid),404);
        return $this->scope($actor,true)->where('public_id',strtolower($uuid))->firstOrFail();
    }
    public static function literalSearch(Builder $query,string $term):void {
        $like='%'.strtr($term,['!'=>'!!','%'=>'!%','_'=>'!_']).'%';
        $query->where(fn($q)=>$q->whereRaw("reference LIKE ? ESCAPE '!'",[$like])->orWhereRaw("subject LIKE ? ESCAPE '!'",[$like]));
    }
    private function fresh(User $actor,int $epoch,bool $admin):User {
        $fresh=User::query()->whereKey($actor->id)->lockForUpdate()->firstOrFail();
        abort_unless($fresh->status==='active' && (int)$fresh->admin_security_version===$epoch && $fresh->role===$actor->role,403);
        abort_unless($admin?$fresh->isAdmin():($fresh->role==='participant'&&!config('pilot.mode')),403);
        return $fresh;
    }
    public static function clean(array $input,array $rules):array {
        foreach($input as $key=>$value){
            if(!array_key_exists($key,$rules)&&$key!=='_token')throw ValidationException::withMessages(['form'=>'Data formulir tidak dikenali.']);
            if(is_string($value)&&(!mb_check_encoding($value,'UTF-8')||preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/',$value)))throw ValidationException::withMessages([$key=>'Teks mengandung karakter yang tidak valid.']);
            if(is_string($value))$input[$key]=trim($value);
        }
        return Validator::make($input,$rules)->validate();
    }
    public function create(User $actor,int $epoch,array $input):SupportFeedback {
        $data=self::clean($input,['submission_key'=>'required|uuid','category'=>'required|in:'.implode(',',array_keys(self::CATEGORIES)),'area'=>'nullable|in:'.implode(',',array_keys(self::AREAS)),'subject'=>'required|string|min:5|max:120','body'=>'required|string|min:20|max:2000']);
        abort_unless(PublicReference::isUuid($data['submission_key']),422);
        $key=strtolower($data['submission_key']);$values=['category'=>$data['category'],'area'=>$data['area']??null,'subject'=>$data['subject'],'body'=>$data['body']];
        $hash=hash('sha256',json_encode($values,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE));
        for($i=0;$i<4;$i++){
            try{return DB::transaction(function()use($actor,$epoch,$key,$values,$hash){
                $fresh=$this->fresh($actor,$epoch,false);$q=$this->scope($fresh,false);
                if($existing=$q->where('submission_key',$key)->first()){abort_unless(hash_equals($existing->submission_hash,$hash),409,'Referensi kiriman sudah digunakan untuk isi berbeda.');return $existing;}
                $f=new SupportFeedback();$f->forceFill($values+['user_id'=>$fresh->id,'public_id'=>PublicReference::uuid(),'reference'=>'FB-'.strtoupper(bin2hex(random_bytes(8))),'status'=>'new','restricted'=>$values['category']==='other','revision'=>1,'submission_key'=>$key,'submission_hash'=>$hash]);$f->save();
                $this->record($fresh,$f,'created',null,'new',null,null);return $f;
            },3);}catch(\Illuminate\Database\QueryException $e){if(($e->errorInfo[1]??null)!==1062||$i===3)throw $e;}
        }
        throw new \RuntimeException('Cannot allocate feedback reference');
    }
    public function mutate(User $actor,int $epoch,string $uuid,string $action,array $input):SupportFeedback {
        abort_unless(in_array($action,['status','note'],true),404);
        $rules=['revision'=>'required|integer|min:1|max:2147483646','confirmed'=>'required|accepted'];
        if($action==='status')$rules+=['status'=>'required|in:reviewed,closed','decision'=>'required_if:status,closed|nullable|in:'.implode(',',array_keys(self::DECISIONS)),'body'=>'required_if:status,closed|nullable|string|min:12|max:500'];
        else $rules+=['body'=>'required|string|min:1|max:1000'];
        $data=self::clean($input,$rules);abort_unless(PublicReference::isUuid($uuid),404);
        if($action==='status'&&$data['status']==='reviewed'&&(!empty($data['decision'])||!empty($data['body'])))throw ValidationException::withMessages(['form'=>'Catatan tindak lanjut hanya diperlukan ketika menutup feedback.']);
        return DB::transaction(function()use($actor,$epoch,$uuid,$action,$data){
            $fresh=$this->fresh($actor,$epoch,true);$f=$this->scope($fresh,true)->where('public_id',strtolower($uuid))->lockForUpdate()->firstOrFail();
            abort_unless($f->revision===(int)$data['revision'],409,'Feedback telah diperbarui. Muat ulang halaman.');
            $from=$f->status;$to=null;$body=$data['body']??null;$decision=null;
            abort_if($from==='closed',409);
            if($action==='status'){
                $to=$data['status'];abort_unless(in_array($to,self::NEXT[$from]??[],true),409);
                if($to==='closed'){$decision=$data['decision'];$f->closed_at=now();}
                $f->status=$to;$kind='status_changed';
            }else $kind='internal_note';
            $f->revision++;$f->save();$this->record($fresh,$f,$kind,$to!==null?$from:null,$to,$body,$decision);return $f;
        },3);
    }
    private function record(User $actor,SupportFeedback $f,string $kind,?string $from,?string $to,?string $body,?string $decision):void {
        $event=new SupportFeedbackEvent();$event->forceFill(['feedback_id'=>$f->id,'actor_id'=>$actor->id,'kind'=>$kind,'decision'=>$decision,'from_status'=>$from,'to_status'=>$to,'body'=>$body,'created_at'=>now()]);$event->save();
        AuditLog::create(['actor_id'=>$actor->id,'action'=>'support.feedback.'.$kind,'subject_type'=>'support_feedback','subject_id'=>$f->id,'before_summary'=>$from?['status'=>$from]:null,'after_summary'=>['reference'=>$f->reference,'category'=>$f->category,'status'=>$f->status,'revision'=>$f->revision,'restricted'=>$f->restricted,'decision'=>$decision],'created_at'=>now()]);
    }
}
