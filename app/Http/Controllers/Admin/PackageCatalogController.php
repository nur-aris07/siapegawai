<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MemberPlan;
use App\Models\PackageUpgradeRequest;
use App\Services\PackageCatalogService;
use App\Services\PackageUpgradeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;

class PackageCatalogController extends Controller
{
    private function guard(Request $request): void
    {
        abort_unless($request->user()?->role === 'superadmin' && $request->user()?->status === 'active', 403);
    }

    public function index(Request $request, PackageCatalogService $catalog): mixed
    {
        $this->guard($request);
        if ($request->ajax()) {
            return DataTables::eloquent(MemberPlan::query()->with(['publishedVersion', 'quizQuotaPolicy'])->select('member_plans.*'))
                ->addColumn('title', fn (MemberPlan $plan) => $plan->publishedVersion?->title ?? $plan->name)
                ->addColumn('draft', fn (MemberPlan $plan) => $plan->versions()->where('status','draft')->exists())
                ->addColumn('url', fn (MemberPlan $plan) => \App\Support\PublicReference::url('admin.packages.show', $plan))
                ->filterColumn('code', fn ($q, $term) => $q->where('member_plans.code','like','%'.$term.'%'))
                ->filterColumn('name', fn ($q, $term) => $q->where('member_plans.name','like','%'.$term.'%'))
                ->orderColumn('name','member_plans.name $1')->orderColumn('code','member_plans.code $1')
                ->orderColumn('tier','member_plans.tier $1')->escapeColumns(['*'])->toJson();
        }
        return view('admin.packages.index', ['plans' => MemberPlan::query()->with('publishedVersion')->orderBy('tier')->get(),
            'requests' => PackageUpgradeRequest::query()
            ->with(['participant','sourcePlan','targetPlan','targetVersion'])
            ->where('status','pending')->orderBy('created_at')->limit(5)->get()]);
    }

    public function ordering(Request $request, PackageCatalogService $catalog): mixed
    {
        $this->guard($request);
        return view('admin.packages.ordering', [
            'plans' => MemberPlan::query()->with('publishedVersion')->orderBy('tier')->orderBy('id')->get(),
            'fingerprint' => $catalog->orderFingerprint(),
        ]);
    }

    public function saveOrdering(Request $request, PackageCatalogService $catalog): RedirectResponse
    {
        $this->guard($request);
        $data = $request->validate([
            'order' => ['required', 'array', 'min:1', 'max:255'],
            'order.*' => ['required', 'integer', 'distinct', 'min:1'],
            'fingerprint' => ['required', 'string', 'size:64'],
            'confirmed' => ['required', 'accepted'],
        ]);
        $changed = $catalog->reorder($request->user(), $data['order'], $data['fingerprint']);
        return redirect()->route('admin.packages.ordering')->with('success',
            $changed ? 'Urutan paket berhasil disimpan.' : 'Urutan paket tidak berubah.');
    }

    public function show(Request $request, MemberPlan $plan, PackageCatalogService $catalog): mixed
    {
        $this->guard($request);
        $plan->load(['publishedVersion', 'quizQuotaPolicy']);
        $draft = $plan->versions()->where('status', 'draft')->first();

        // Preserve the existing JSON contract for explicit API consumers.
        // Normal navigation goes to a full-page, server-rendered editor.
        if ($request->wantsJson()) {
            return response()->json(['id' => \App\Support\PublicReference::value($plan), 'code' => $plan->code, 'name' => $plan->name,
                'availability' => $plan->availability, 'is_archived' => $plan->is_archived,
                'published' => $plan->publishedVersion ? ['title' => $plan->publishedVersion->title,
                    'summary' => $plan->publishedVersion->summary, 'version' => $plan->publishedVersion->version_no] : null,
                'draft' => $draft ? ['title' => $draft->title, 'summary' => $draft->summary,
                    'benefits' => implode("\n", $draft->benefits ?? []), 'version' => $draft->version_no,
                    'fingerprint' => $catalog->fingerprint($draft)] : null,
                'urls' => [
                    'update' => \App\Support\PublicReference::url('admin.packages.draft.update', $plan),
                    'revision' => \App\Support\PublicReference::url('admin.packages.revision', $plan),
                    'publish' => \App\Support\PublicReference::url('admin.packages.publish', $plan),
                    'discard' => \App\Support\PublicReference::url('admin.packages.discard', $plan),
                    'availability' => \App\Support\PublicReference::url('admin.packages.availability', $plan),
                    'preview' => \App\Support\PublicReference::url('admin.packages.preview', $plan),
                ]]);
        }

        return view('admin.packages.show', [
            'plan' => $plan,
            'published' => $plan->publishedVersion,
            'draft' => $draft,
            'draftFingerprint' => $draft ? $catalog->fingerprint($draft) : null,
            'versions' => $plan->versions()->orderByDesc('version_no')->get(),
            'entitlementEditor' => app(\App\Services\MemberEntitlementService::class)->enabled() && app(\App\Services\MemberEntitlementService::class)->managed($plan),
        ]);
    }

    public function store(Request $request, PackageCatalogService $catalog): RedirectResponse
    {
        $this->guard($request);
        $data = $request->validate([
            'code' => ['required','string','regex:/^[A-Z][A-Z0-9_]{1,31}$/','unique:member_plans,code'],
            'name' => ['required','string','max:80'],
            'is_paid' => ['required','boolean'], 'summary' => ['required','string','max:2000'],
            'benefits' => ['nullable','string','max:2500'],
        ]);
        $plan = $catalog->create($request->user(), $data);
        return redirect()->route('admin.packages.index')->with('success','Paket '.$plan->code.' dibuat sebagai draft.');
    }

    private function draftFields(Request $request): array
    {
        return $request->validate(['title' => ['required','string','max:120'],
            'summary' => ['required','string','max:2000'], 'benefits' => ['nullable','string','max:2500'],
            'fingerprint' => ['required','string','size:64'],
            'price_idr'=>['sometimes','required','integer','min:0','max:100000000'],
            'duration_days'=>['required_with:price_idr','integer','min:0','max:365'],
            'qq_ids'=>['sometimes','array','max:100'],'qq_ids.*'=>['integer','distinct','min:1'],
            'cat_ids'=>['sometimes','array','max:100'],'cat_ids.*'=>['integer','distinct','min:1'],
            'class_ids'=>['sometimes','array','max:100'],'class_ids.*'=>['integer','distinct','min:1']]);
    }

    public function preview(Request $request, MemberPlan $plan, PackageCatalogService $catalog): mixed
    {
        $this->guard($request);
        $data = $this->draftFields($request);
        $draft = $plan->versions()->where('status','draft')->firstOrFail();
        if (!hash_equals($catalog->fingerprint($draft), $data['fingerprint'])) {
            return back()->withErrors(['fingerprint' => 'Draft telah berubah. Muat ulang.']);
        }
        return view('admin.packages.preview', ['plan' => $plan,'title' => $data['title'],
            'summary' => $data['summary'],'benefits' => $catalog->benefitLines($data['benefits'] ?? ''),
            'published' => $plan->publishedVersion, 'fingerprint' => $data['fingerprint'],
            'terms' => array_key_exists('price_idr',$data) ? app(\App\Services\MemberEntitlementService::class)->terms($plan,$data) : $draft->entitlement_terms]);
    }

    public function updateDraft(Request $request, MemberPlan $plan, PackageCatalogService $catalog): RedirectResponse
    {
        $this->guard($request);
        $catalog->updateDraft($request->user(), $plan, $this->draftFields($request));
        return back()->with('success','Draft diperbarui. Versi publik tetap tidak berubah.');
    }

    public function revision(Request $request, MemberPlan $plan, PackageCatalogService $catalog): RedirectResponse
    {
        $this->guard($request);
        $request->validate(['confirmed' => ['required','accepted']]);
        $catalog->startRevision($request->user(), $plan);
        return back()->with('success','Draft revisi dibuat; versi publik tetap aktif.');
    }

    public function publish(Request $request, MemberPlan $plan, PackageCatalogService $catalog): RedirectResponse
    {
        $this->guard($request);
        $data = $request->validate(['confirmed' => ['required','accepted'], 'fingerprint' => ['required','string','size:64']]);
        $catalog->publish($request->user(), $plan, $data['fingerprint']);
        return back()->with('success','Versi baru diterbitkan.');
    }

    public function discard(Request $request, MemberPlan $plan, PackageCatalogService $catalog): RedirectResponse
    {
        $this->guard($request);
        $request->validate(['confirmed' => ['required','accepted']]);
        $catalog->discard($request->user(), $plan);
        return back()->with('success','Draft dibatalkan tanpa mengubah versi publik.');
    }

    public function availability(Request $request, MemberPlan $plan, PackageCatalogService $catalog): RedirectResponse
    {
        $this->guard($request);
        $data = $request->validate(['availability' => ['required', Rule::in(['planned','requestable','closed','archived'])],
            'confirmed' => ['required','accepted']]);
        $catalog->availability($request->user(), $plan, $data['availability']);
        return back()->with('success','Ketersediaan paket diperbarui. Keanggotaan existing tidak dicabut.');
    }

    private function contentModel(string $kind): string
    {
        return match($kind) { 'qq'=>\App\Models\QuickQuiz::class,'cat'=>\App\Models\TryoutPackage::class,'class'=>\App\Models\LearningClass::class,default=>abort(404) };
    }

    public function contentAccess(Request $request): mixed
    {
        $this->guard($request);
        abort_unless(app(\App\Services\MemberEntitlementService::class)->enabled(),403);
        $kindInput=$request->query('kind','qq');
        $type=\App\Support\PublicReference::kind($kindInput);
        $data=\Illuminate\Support\Facades\Validator::make(array_replace($request->all(),['edit'=>$type?\App\Support\PublicReference::input($type,$request->query('edit')):$request->query('edit')]),['kind'=>['nullable',Rule::in(['qq','cat','class'])],
            'q'=>['nullable','string','max:100'], 'access'=>['nullable',Rule::in(['general','package','enrollment'])],
            'status'=>['nullable','string','max:30'], 'edit'=>['nullable','integer','min:1']])->validate();
        $kind=$data['kind'] ?? 'qq';$model=$this->contentModel($kind);
        if ($request->routeIs('admin.packages.content-access')) return \App\Support\PublicReference::redirect('admin.learning.content-access',['kind'=>$kind]);
        $query=$model::query();
        if ($kind==='qq') $query->with(['currentVersion','versions'=>fn($q)=>$q->where('status','draft')->orderByDesc('version_number')]);
        $title=static fn($item)=>$kind==='qq' ? ($item->currentVersion?->title ?? $item->versions->first()?->title ?? $item->code) : ($kind==='cat' ? $item->name : $item->title);
        $code=static fn($item)=>$kind==='class' ? $item->slug : $item->code;
        if (isset($data['edit']) && !$request->ajax()) {
            $item=$query->findOrFail($data['edit']);
            return view('admin.packages.content-access-edit',['kind'=>$kind,'item'=>$item,'title'=>$title($item),'code'=>$code($item)]);
        }
        $term=trim($data['q']??'');$access=$data['access']??null;$status=$data['status']??null;
        if ($access) $query->where('entitlement_access',$access);
        if ($status) $query->where('status',$status);
        if ($term!=='') $query->where(function($q) use($kind,$term){
            $like='%'.$term.'%';
            if ($kind==='qq') $q->where('code','like',$like)->orWhereHas('versions',fn($v)=>$v->where('title','like',$like));
            elseif ($kind==='cat') $q->where('code','like',$like)->orWhere('name','like',$like);
            else $q->where('slug','like',$like)->orWhere('title','like',$like);
        });
        if ($request->ajax()) {
            $request->merge(['columns'=>[['data'=>'id','name'=>'id','searchable'=>'false','orderable'=>'true']], 'order'=>[['column'=>0,'dir'=>'desc']], 'search'=>['value'=>'','regex'=>'false'], 'length'=>min(50,max(10,(int)$request->input('length',15))), 'start'=>max(0,(int)$request->input('start',0))]);
            return DataTables::eloquent($query)->addColumn('title_display',$title)->addColumn('code_display',$code)
                ->addColumn('url',fn($item)=>\App\Support\PublicReference::url('admin.learning.content-access',['kind'=>$kind,'edit'=>$item->id]))
                ->only(['id','title_display','code_display','status','entitlement_access','url'])->escapeColumns([])->toJson();
        }
        $items=$query->orderByDesc('id')->paginate(15)->withQueryString();
        $statuses=$model::query()->distinct()->orderBy('status')->pluck('status');
        return view('admin.packages.content-access',compact('kind','items','title','code','term','access','status','statuses'));
    }

    public function saveContentAccess(Request $request): RedirectResponse
    {
        $this->guard($request);
        abort_unless(app(\App\Services\MemberEntitlementService::class)->enabled(),403);
        $data=$request->validate(['kind'=>['required',Rule::in(['qq','cat','class'])],'id'=>['required','integer','min:1'],
            'access'=>['required',Rule::in(['general','package','enrollment'])],'confirmed'=>['required','accepted'],
            'expected_access'=>['required',Rule::in(['general','package','enrollment'])]]);
        abort_if($data['kind']!=='class' && $data['access']==='enrollment',422);
        $model=$this->contentModel($data['kind']);
        \Illuminate\Support\Facades\DB::transaction(function() use($request,$data,$model): void {
            $item=$model::query()->lockForUpdate()->findOrFail($data['id']);
            if ($data['kind']==='class' && $data['access']!=='enrollment' && ($item->capacity!==null)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['access'=>'Kelas otomatis harus tanpa batas kapasitas; akses peserta baru berlaku saat kelas dibuka.']);
            }
            $before=$item->entitlement_access;
            if (isset($data['expected_access']) && $before!==$data['expected_access']) throw \Illuminate\Validation\ValidationException::withMessages(['access'=>'Klasifikasi sudah berubah. Buka ulang rincian sebelum menyimpan.']);
            if ($before===$data['access']) return;
            $item->forceFill(['entitlement_access'=>$data['access']])->save();
            \App\Models\AuditLog::query()->create(['actor_id'=>$request->user()->id,'action'=>'package.content_access_changed','subject_type'=>$model,
                'subject_id'=>$item->id,'before_summary'=>['access'=>$before],'after_summary'=>['access'=>$data['access']],'created_at'=>now()]);
        },3);
        return \App\Support\PublicReference::redirect('admin.learning.content-access',['kind'=>$data['kind']])->with('success','Klasifikasi akses disimpan.');
    }

    public function requests(Request $request): mixed
    {
        $this->guard($request);
        $data=\Illuminate\Support\Facades\Validator::make(array_replace($request->all(),['request'=>\App\Support\PublicReference::input('PackageUpgradeRequest',$request->query('request'))]),['status'=>['nullable',Rule::in(['pending','completed','rejected'])], 'q'=>['nullable','string','max:100'], 'request'=>['nullable','integer','min:1']])->validate();
        $status=$data['status'] ?? null; $term=trim($data['q'] ?? '');
        $query=PackageUpgradeRequest::query()->with(['participant','sourcePlan','targetPlan','targetVersion']);
        if ($status) $query->where('status',$status);
        if ($term!=='') $query->where(fn($q)=>$q->where('reference','like','%'.$term.'%')->orWhereHas('participant',fn($p)=>$p->where('name','like','%'.$term.'%')->orWhere('email','like','%'.$term.'%')));
        if ($request->ajax()) {
            // A fixed projection and sort; no sensitive model attributes or raw HTML.
            $request->merge(['columns'=>[['data'=>'id','name'=>'id','searchable'=>'false','orderable'=>'true']], 'order'=>[['column'=>0,'dir'=>'desc']], 'search'=>['value'=>'','regex'=>'false'], 'length'=>min(50,max(10,(int)$request->input('length',15))), 'start'=>max(0,(int)$request->input('start',0))]);
            return DataTables::eloquent($query->select('package_upgrade_requests.*'))
                ->addColumn('participant_name',fn($r)=>$r->participant->name)
                ->addColumn('target_title',fn($r)=>$r->targetVersion->title)
                ->addColumn('quote_display',fn($r)=>$r->quote_terms ? 'Rp'.number_format($r->quote_terms['price_idr'],0,',','.') : 'Manual')
                ->addColumn('created_display',fn($r)=>$r->created_at->timezone('Asia/Jakarta')->format('d M Y H:i').' WIB')
                ->addColumn('url',fn($r)=>\App\Support\PublicReference::url('admin.packages.requests',['request'=>$r->id]))
                ->only(['id','reference','participant_name','target_title','quote_display','status','created_display','url'])->escapeColumns(['*'])->toJson();
        }
        $selected=isset($data['request']) ? PackageUpgradeRequest::query()->with(['participant','sourcePlan','targetPlan','targetVersion'])->findOrFail($data['request']) : null;
        if ($selected) return view('admin.packages.request-detail',['upgrade'=>$selected]);
        $requests=$query->orderByDesc('id')->paginate(15)->withQueryString();
        $counts=PackageUpgradeRequest::query()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total','status');
        return view('admin.packages.requests',compact('requests','selected','status','term','counts'));
    }

    public function decide(Request $request, PackageUpgradeRequest $upgrade, PackageUpgradeService $service): RedirectResponse
    {
        $this->guard($request);
        $data = $request->validate(['decision' => ['required',Rule::in(['completed','rejected'])],
            'reason' => ['required','string','min:12','max:500'], 'confirmed' => ['required','accepted'],
            'manual_verified' => ['required_if:decision,completed','accepted'], 'payment_method'=>['nullable','string','max:80']]);
        $service->decide($request->user(), $upgrade, $data['decision'], $data['reason'], !empty($data['manual_verified']), $data['payment_method']??null);
        return \App\Support\PublicReference::redirect('admin.packages.requests',['request'=>$upgrade->id])->with('success','Pengajuan telah diproses secara manual dan dicatat di audit.');
    }
    public function receipt(Request $request, PackageUpgradeRequest $upgrade): mixed
    {
        $this->guard($request);
        abort_unless(app(\App\Services\MemberEntitlementService::class)->enabled() && $upgrade->status==='completed' && is_array($upgrade->payment_confirmation) && ($upgrade->payment_confirmation['qa']??false)===true,404);
        return response(\App\Support\PaymentConfirmationPdf::render($upgrade->payment_confirmation),200)
            ->header('Content-Type','application/pdf')
            ->header('Content-Disposition','attachment; filename="'.\App\Support\PaymentConfirmationPdf::filename($upgrade->payment_confirmation).'"')
            ->header('X-Content-Type-Options','nosniff')
            ->header('Cache-Control','private, no-store');
    }
}
