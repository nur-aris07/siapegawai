<?php
namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\TryoutAttempt;
use App\Models\TryoutPackage;
use App\Services\MemberTryoutService;
use App\Services\MemberSubjectAnalysisService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;
use App\Services\AssessmentReviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MemberTryoutController extends Controller
{
    private function owned(Request $request, TryoutAttempt $attempt): void
    {
        abort_unless((int)$attempt->user_id === (int)$request->user()->id,403);
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $entitlement = app(\App\Services\MemberEntitlementService::class);
        $query = TryoutPackage::query()->where('status','published')->withCount('items')->orderByDesc('published_at')->orderByDesc('id');
        [$available,$locked] = \App\Services\ParticipantCatalog::access($query,$entitlement->scope($user),'cat');
        $data = \App\Services\ParticipantCatalog::pages($request,$available,$locked,fn($q,$term) => $q->where(fn($p) => $p->where(fn($n)=>\App\Services\ParticipantCatalog::match($n,'name',$term))->orWhere(fn($n)=>\App\Services\ParticipantCatalog::match($n,'code',$term))));
        $owned = TryoutAttempt::query()->where('user_id',$user->id);
        $active = (clone $owned)->where('status','in_progress')->where('expires_at','>',now())->with('package:id,code,name')->latest('id')->paginate(12,['*'],'active_page')->withQueryString();
        $ids = $data['catalogAvailable']->getCollection()->modelKeys();
        $counts = (clone $owned)->whereIn('tryout_package_id',$ids)->selectRaw('tryout_package_id, COUNT(*) AS total')->groupBy('tryout_package_id')->pluck('total','tryout_package_id');
        $activeIds = (clone $owned)->whereIn('tryout_package_id',$ids)->where('status','in_progress')->where('expires_at','>',now())->selectRaw('tryout_package_id, MAX(id) AS attempt_id')->groupBy('tryout_package_id')->pluck('attempt_id','tryout_package_id');
        $recent = [];
        foreach ($ids as $id) $recent[$id] = (clone $owned)->where('tryout_package_id',$id)->where(fn($q)=>$q->where('status','!=','in_progress')->orWhere('expires_at','<=',now()))->latest('id')->limit(2)->get();
        return view('member.tryouts.index',$data+compact('active','counts','activeIds','recent'));
    }

    public function start(Request $request, TryoutPackage $package, MemberTryoutService $service): RedirectResponse
    {
        $attempt=$service->start($request->user(),$package);
        return \App\Support\PublicReference::redirect('member.tryouts.take',$attempt);
    }

    public function take(Request $request, TryoutAttempt $attempt, MemberTryoutService $service): View|RedirectResponse
    {
        $this->owned($request,$attempt);
        $attempt=$service->expire($attempt);
        if ($attempt->status !== 'in_progress') return \App\Support\PublicReference::redirect('member.tryouts.result',$attempt);
        $attempt->load('package');
        $items=$attempt->package->items()->with(['version.options','version.media','version.question.topic.subject'])->get();
        $answers=$attempt->answers()->get()->keyBy('tryout_package_item_id');
        return view('member.tryouts.take',compact('attempt','items','answers'));
    }

    public function save(Request $request, TryoutAttempt $attempt, MemberTryoutService $service): JsonResponse
    {
        $this->owned($request,$attempt);
        $data=$request->validate([
            'item_id'=>['required','integer'],
            'answer'=>['present','nullable','string','in:A,B,C,D,E'],
            'flagged'=>['required','boolean'],
        ]);
        $result=$service->save($attempt,(int)$data['item_id'],$data['answer']??null,(bool)$data['flagged']);
        if ($result['closed']) return response()->json(['message'=>'Waktu telah habis atau sesi sudah selesai.','result_url'=>\App\Support\PublicReference::url('member.tryouts.result',$attempt)],409);
        return response()->json(['saved'=>true,'answered'=>$result['answered']]);
    }

    public function submit(Request $request, TryoutAttempt $attempt, MemberTryoutService $service): RedirectResponse
    {
        $this->owned($request,$attempt);
        $service->submit($attempt);
        return \App\Support\PublicReference::redirect('member.tryouts.result',$attempt)->with('success','Jawaban tryout telah dikumpulkan.');
    }

    public function result(Request $request, TryoutAttempt $attempt, MemberTryoutService $service, MemberSubjectAnalysisService $analysis, AssessmentReviewService $review): Response|RedirectResponse
    {
        $this->owned($request,$attempt);
        $attempt=$service->expire($attempt);
        if ($attempt->status === 'in_progress') return \App\Support\PublicReference::redirect('member.tryouts.take',$attempt);
        $filter = $request->query('filter'); $topic = $request->query('topic');
        $data = $review->overview($attempt,(int)$request->user()->id,null,is_string($filter) ? $filter : 'semua',is_string($topic) ? $topic : null);
        $data['subjectAnalysis'] = $analysis->forAttempt($attempt);
        $data['routePrefix'] = 'member.tryouts'; $data['routeParams'] = ['attempt'=>$attempt];
        return response()->view('member.tryouts.result',$data)->header('Cache-Control','private, no-store')->header('X-Robots-Tag','noindex, nofollow, noarchive');
    }
}
