<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\{User,AuditLog};
use App\Services\AdministratorAccountService;
use App\Support\PublicReference as Ref;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

final class AdministratorController extends Controller
{
    private function critical(Request $request,array $extra=[]): array
    {
        return $request->validate($extra+['current_password'=>'required|string','reason'=>'required|string|min:12|max:500','confirmed'=>'required|accepted']);
    }
    public function index(Request $request,AdministratorAccountService $service)
    {
        $query=User::query()->whereIn('role',['operational_admin','superadmin']);
        if ($request->ajax()) {
            $this->tableRequest($request, ['name','email','role','status','created_at','detail_url']);
            return DataTables::eloquent($query->select(['id','name','email','role','status','created_at']))
                ->filter(function ($q) use ($request) {
                    $term=$request->input('search.value');
                    if ($term) $q->where(fn($x)=>$x->where('name','like','%'.$term.'%')->orWhere('email','like','%'.$term.'%'));
                    foreach (['role'=>['operational_admin','superadmin'],'status'=>['pending','active','suspended','rejected']] as $field=>$values)
                        if (in_array($request->input($field),$values,true)) $q->where($field,$request->input($field));
                })
                ->addColumn('detail_url',fn(User $u)=>Ref::url('admin.administrators.show',$u))
                ->addColumn('invited',fn(User $u)=>$u->status==='pending' && $service->invited($u))
                ->editColumn('created_at',fn(User $u)=>$u->created_at?->timezone('Asia/Jakarta')->format('d M Y H:i'))
                ->only(['name','email','role','status','created_at','detail_url','invited'])->escapeColumns([])->toJson();
        }
        $search=$request->query('q'); if(is_string($search)&&$search!=='') $query->where(fn($q)=>$q->where('name','like','%'.mb_substr($search,0,120).'%')->orWhere('email','like','%'.mb_substr($search,0,120).'%'));
        foreach(['role'=>['operational_admin','superadmin'],'status'=>['pending','active','suspended','rejected']] as $field=>$values) if(in_array($request->query($field),$values,true)) $query->where($field,$request->query($field));
        return view('admin.administrators.index',['accounts'=>$query->orderBy('name')->orderBy('id')->paginate(15)->withQueryString(),'service'=>$service]);
    }
    public function create() { return view('admin.administrators.create'); }
    public function show(Request $request,User $user,AdministratorAccountService $service)
    {
        abort_unless($user->isAdmin(),404);
        if ($request->ajax()) {
            $this->tableRequest($request,['created_at','action','description']);
            $query=AuditLog::query()->where('subject_type','user')->where('subject_id',$user->id)->where('action','like','administrator.%');
            return DataTables::eloquent($query)
                ->filter(function ($q) use ($request) {
                    $term=$request->input('search.value');
                    if ($term) $q->where(fn($x)=>$x->where('action','like','%'.$term.'%')->orWhere('after_summary','like','%'.$term.'%'));
                    if (array_key_exists((string)$request->input('kind'),self::ACTIONS)) $q->where('action',$request->input('kind'));
                })
                ->editColumn('created_at',fn(AuditLog $a)=>$a->created_at?->timezone('Asia/Jakarta')->format('d M Y H:i'))
                ->editColumn('action',fn(AuditLog $a)=>self::ACTIONS[$a->action]??'Tindakan administrator')
                ->addColumn('description',fn(AuditLog $a)=>$a->after_summary['reason']??self::OUTCOMES[$a->after_summary['outcome']??'']??self::OUTCOMES[$a->after_summary['status']??'']??'—')
                ->only(['created_at','action','description'])->escapeColumns([])->toJson();
        }
        return view('admin.administrators.show',['account'=>$user,'invited'=>$service->invited($user),'previouslyActive'=>$user->activated_at!==null || AuditLog::query()->where('subject_type','user')->where('subject_id',$user->id)->where('action','administrator.suspended')->exists(),'actions'=>self::ACTIONS]);
    }
    private const ACTIONS=['administrator.created'=>'Akun dibuat','administrator.invitation_disabled'=>'Undangan belum dikirim','administrator.invitation_failed'=>'Pengiriman gagal','administrator.invitation_throttled'=>'Pengiriman dibatasi','administrator.invitation_mailer_accepted'=>'Permintaan email diterima mailer','administrator.invitation_activated'=>'Aktivasi akun','administrator.suspended'=>'Akun ditangguhkan','administrator.restored'=>'Akun dipulihkan'];
    private const OUTCOMES=['pending'=>'Diundang','active'=>'Aktif','suspended'=>'Ditangguhkan','disabled'=>'Pengiriman belum aktif','failed'=>'Pengiriman gagal','throttled'=>'Pengiriman dibatasi','mailer_accepted'=>'Diterima mailer'];
    private function tableRequest(Request $request,array $fields):void
    {
        $data=$request->validate(['draw'=>'required|integer|min:0','start'=>'required|integer|min:0|max:1000000','length'=>'required|integer|min:1|max:100','search.value'=>'nullable|string|max:120','order.0.column'=>'required|integer|min:0|max:'.(count($fields)-2),'order.0.dir'=>'required|in:asc,desc','role'=>'nullable|string|max:40','status'=>'nullable|string|max:40','kind'=>'nullable|string|max:80']);
        $request->query->set('columns',array_map(fn($f)=>['data'=>$f,'name'=>$f,'searchable'=>'false','orderable'=>'true','search'=>['value'=>'','regex'=>'false']],$fields));
        $request->query->set('order',[['column'=>$data['order'][0]['column'],'dir'=>$data['order'][0]['dir']]]);
        $request->query->set('search',['value'=>$data['search']['value']??'','regex'=>'false']);
    }
    private function notice(string $status): string
    {
        return match($status) {'mailer_accepted'=>'Permintaan email diterima mailer; penerimaan belum dikonfirmasi.','throttled'=>'Pengiriman masih dibatasi. Coba kembali setelah jeda.','failed'=>'Pengiriman gagal. Akun tetap diundang.','disabled'=>'Undangan belum dikirim. Pengiriman email staff belum diaktifkan.',default=>'Undangan belum dikirim.'};
    }
    public function store(Request $request,AdministratorAccountService $service)
    {
        if(is_string($request->input('email'))) $request->merge(['email'=>mb_strtolower(trim($request->input('email')))]);
        $data=$this->critical($request,['name'=>'required|string|min:2|max:120','email'=>'required|email:rfc|max:255|unique:users,email','role'=>'prohibited','status'=>'prohibited','password'=>'prohibited']);
        $account=$service->create($request->user(),$data);
        return Ref::redirect('admin.administrators.show',$account)->with('success','Akun diundang. '.$this->notice($service->issue($request->user(),$account,$data)));
    }
    public function resend(Request $request,User $user,AdministratorAccountService $service)
    { return back()->with('success',$this->notice($service->issue($request->user(),$user,$this->critical($request)))); }
    public function status(Request $request,User $user,AdministratorAccountService $service)
    { $service->changeStatus($request->user(),$user,$this->critical($request,['action'=>'required|in:suspend,restore'])); return back()->with('success','Status akun diperbarui. Sesi lama tidak berlaku.'); }
}
