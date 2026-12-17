<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\SupportFeedback;
use App\Services\SupportFeedbackService as Support;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Yajra\DataTables\Facades\DataTables;
final class FeedbackController extends Controller {
    private const FIELDS=['reference','subject','category','status','created_at','updated_at'];
    public function index(Request $r,Support $s){
        $q=$s->scope($r->user(),true);
        if(!$r->ajax())return view('admin.feedback.index');
        $data=$r->validate(['draw'=>'required|integer|min:0|max:2147483647','start'=>'required|integer|min:0|max:100000','length'=>'required|integer|in:15,30,50','search.value'=>'nullable|string|max:100','category'=>'nullable|in:'.implode(',',array_keys(Support::CATEGORIES)),'status'=>'nullable|in:'.implode(',',array_keys(Support::STATUSES)),'from'=>'nullable|date_format:Y-m-d','to'=>'nullable|date_format:Y-m-d','order.0.column'=>'required|integer|min:0|max:5','order.0.dir'=>'required|in:asc,desc']);
        $from=empty($data['from'])?null:Carbon::createFromFormat('!Y-m-d',$data['from'],'Asia/Jakarta');$to=empty($data['to'])?null:Carbon::createFromFormat('!Y-m-d',$data['to'],'Asia/Jakarta');
        if($from&&$to&&($to<$from||$from->diffInDays($to)>365))throw ValidationException::withMessages(['to'=>'Rentang tanggal maksimal 366 hari.']);
        // Replace untrusted DataTables column/order definitions; only server whitelist can reach SQL.
        $r->query->replace(['draw'=>(int)$data['draw'],'start'=>(int)$data['start'],'length'=>(int)$data['length'],'columns'=>array_map(fn($f)=>['data'=>$f,'name'=>$f,'searchable'=>'false','orderable'=>'false','search'=>['value'=>'','regex'=>'false']],self::FIELDS),'search'=>['value'=>'','regex'=>'false'],'order'=>[]]);
        $field=self::FIELDS[$data['order'][0]['column']];$dir=$data['order'][0]['dir'];
        $q->select(['id','public_id',...self::FIELDS]);
        $response=DataTables::eloquent($q)->filter(function($q)use($data,$from,$to){
            if(isset($data['search']['value'])&&$data['search']['value']!=='')Support::literalSearch($q,$data['search']['value']);
            foreach(['category','status'] as $f)if(!empty($data[$f]))$q->where($f,$data[$f]);
            if($from)$q->where('created_at','>=',$from->copy()->utc());if($to)$q->where('created_at','<',$to->copy()->addDay()->utc());
        })->order(fn($q)=>$q->orderBy($field,$dir)->orderBy('id',$dir))
            ->addColumn('detail_url',fn(SupportFeedback $f)=>route('admin.feedback.show',$f->public_id))
            ->editColumn('created_at',fn(SupportFeedback $f)=>$f->created_at->timezone('Asia/Jakarta')->format('d M Y H:i'))
            ->editColumn('updated_at',fn(SupportFeedback $f)=>$f->updated_at->timezone('Asia/Jakarta')->format('d M Y H:i'))
            ->only([...self::FIELDS,'detail_url'])->escapeColumns([])->toJson();
        $raw=$response->getData(true);abort_if(isset($raw['error']),503);
        return response()->json(['draw'=>(int)$raw['draw'],'recordsTotal'=>(int)$raw['recordsTotal'],'recordsFiltered'=>(int)$raw['recordsFiltered'],'data'=>array_map(fn($row)=>array_intersect_key($row,array_flip([...self::FIELDS,'detail_url'])),$raw['data'])]);
    }
    public function show(Request $r,string $feedback,Support $s){return $this->detail($s->find($r->user(),$feedback));}
    private function detail(SupportFeedback $f,array $errors=[],int $code=200){return response()->view('admin.feedback.show',['feedback'=>$f,'events'=>$f->events()->orderBy('created_at')->orderBy('id')->paginate(20),'feedbackErrors'=>$errors],$code);}
    private function command(Request $r,string $feedback,Support $s,string $action){
        $f=$s->find($r->user(),$feedback);
        try{$f=$s->mutate($r->user(),(int)$r->session()->get('siapegawai_admin_security_version',0),$feedback,$action,$r->all());}
        catch(ValidationException $e){return $this->detail($s->find($r->user(),$feedback),$e->errors(),422);}
        catch(\Illuminate\Database\QueryException){abort(503,'Penyimpanan feedback belum tersedia.');}
        return redirect()->route('admin.feedback.show',$f->public_id)->with('success','Feedback diperbarui.');
    }
    public function status(Request $r,string $feedback,Support $s){return $this->command($r,$feedback,$s,'status');}
    public function note(Request $r,string $feedback,Support $s){return $this->command($r,$feedback,$s,'note');}
}
