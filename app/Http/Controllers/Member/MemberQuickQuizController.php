<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\QuickQuiz;
use App\Models\QuickQuizAttempt;
use App\Services\QuickQuizAttemptService;
use App\Services\QuickQuizQuotaService;
use App\Services\QuickQuizReviewService;
use Illuminate\Http\Response;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;

class MemberQuickQuizController extends Controller
{
    public function index(Request $request, QuickQuizQuotaService $quota): View
    {
        $pilot=app(\App\Services\PilotAccessService::class);
        $query = QuickQuiz::query()->where('status','published')->when($pilot->enabled(),fn($q)=>$q->where('current_version_id',$pilot->canStart($request->user())?$pilot->version():0))
            ->whereHas('currentVersion',fn($q)=>$q->where('status','published'))
            ->with(['currentVersion'=>fn($q)=>$q->withCount('items')])->orderByDesc('id');
        $scope = app(\App\Services\MemberEntitlementService::class)->scope($request->user());
        [$available,$locked] = \App\Services\ParticipantCatalog::access($query,$scope,'qq');
        $data = \App\Services\ParticipantCatalog::pages($request,$available,$locked,fn($q,$term) => $q->where(fn($p)=>$p->where(fn($n)=>\App\Services\ParticipantCatalog::match($n,'code',$term))->orWhereHas('currentVersion',fn($n)=>\App\Services\ParticipantCatalog::match($n,'title',$term))));
        $quotaToday = $quota->remaining($request->user());
        $active = QuickQuizAttempt::query()->where('user_id',$request->user()->id)->where('status','active')->when($pilot->enabled(),fn($q)=>$pilot->scopeAttempts($q,$request->user()))
            ->with('version.quiz')->latest('id')->first();
        return view('member.quick-quizzes.index',$data+compact('quotaToday','active'));
    }

    public function show(Request $request, QuickQuiz $quiz, QuickQuizQuotaService $quota): View
    {
        abort_unless($quiz->status==='published' && $quiz->currentVersion?->status==='published',404);
        $pilot=app(\App\Services\PilotAccessService::class);
        if ($pilot->enabled()) { abort_unless($pilot->canStart($request->user()),403); abort_unless((int)$quiz->current_version_id===$pilot->version(),404); }
        app(\App\Services\MemberEntitlementService::class)->assertStart($request->user(),'qq',(int)$quiz->id);
        $quiz->load('currentVersion');
        $count=$quiz->currentVersion->items()->count();
        $quotaToday=$quota->remaining($request->user());
        $active=QuickQuizAttempt::query()->where('user_id',$request->user()->id)->where('status','active')->when($pilot->enabled(),fn($q)=>$pilot->scopeAttempts($q,$request->user()))
            ->with('version.quiz')->latest('id')->first();
        $startKey=Str::random(40);
        return view('member.quick-quizzes.show',compact('quiz','count','quotaToday','active','startKey'));
    }

    public function start(Request $request, QuickQuiz $quiz, QuickQuizAttemptService $service): RedirectResponse
    {
        $validated=$request->validate(['start_key'=>['required','string','regex:/^[A-Za-z0-9_-]{12,80}$/D']]);
        $pilot=app(\App\Services\PilotAccessService::class);
        $version=$pilot->enabled()?(int)$request->validate(['expected_version'=>'required|integer'])['expected_version']:null;
        $attempt=$service->start($request->user(),$quiz,$validated['start_key'],$version);
        return \App\Support\PublicReference::redirect($attempt->status==='active'?'member.quick-quizzes.take':'member.quick-quizzes.result',$attempt);
    }

    private function owned(Request $request, QuickQuizAttempt $attempt): void
    {
        abort_unless((int)$attempt->user_id===(int)$request->user()->id,403);
    }

    /** Present one server-authoritative state as HTML or an escaped Blade fragment for AJAX. */
    private function stateData(QuickQuizAttempt $attempt, QuickQuizAttemptService $service): array
    {
        $attempt->load('version.quiz');
        $item = $service->currentItem($attempt);
        $item?->version?->loadMissing('media');
        abort_unless($item, 500);
        $answer = $attempt->answers()->where('quick_quiz_version_item_id', $item->id)->first();
        $correct = $attempt->phase === 'feedback' ? $item->version->options->firstWhere('is_correct', true) : null;
        return compact('attempt', 'item', 'answer', 'correct');
    }

    private function stateJson(QuickQuizAttempt $attempt, QuickQuizAttemptService $service): JsonResponse
    {
        if ($attempt->status !== 'active') {
            return response()->json(['phase'=>'finished', 'redirect'=>\App\Support\PublicReference::url('member.quick-quizzes.result', $attempt)])
                ->header('Cache-Control', 'no-store');
        }
        return response()->json([
            'phase'=>$attempt->phase,
            'index'=>$attempt->current_index + 1,
            'total'=>$attempt->total_questions,
            'seconds_per_question'=>$attempt->version->seconds_per_question,
            'html'=>view('member.quick-quizzes.partials.exam', $this->stateData($attempt, $service))->render(),
        ])->header('Cache-Control', 'no-store');
    }

    public function take(Request $request, QuickQuizAttempt $attempt, QuickQuizAttemptService $service): View|RedirectResponse|JsonResponse
    {
        $this->owned($request, $attempt);
        $attempt=$service->read($attempt);
        if ($request->expectsJson()) return $this->stateJson($attempt, $service);
        if ($attempt->status !== 'active') return \App\Support\PublicReference::redirect('member.quick-quizzes.result', $attempt);
        return view('member.quick-quizzes.take', $this->stateData($attempt, $service));
    }

    public function answer(Request $request, QuickQuizAttempt $attempt, QuickQuizAttemptService $service): RedirectResponse|JsonResponse
    {
        $this->owned($request, $attempt);
        $data=$request->validate(['item_id'=>['required','integer'],'answer'=>['present','nullable','string','in:A,B,C,D,E']]);
        $attempt=$service->answer($attempt, (int)$data['item_id'], $data['answer'] ?? null);
        if ($request->expectsJson()) return $this->stateJson($attempt, $service);
        return \App\Support\PublicReference::redirect('member.quick-quizzes.take', $attempt);
    }

    public function next(Request $request, QuickQuizAttempt $attempt, QuickQuizAttemptService $service): RedirectResponse|JsonResponse
    {
        $this->owned($request, $attempt);
        $attempt=$service->next($attempt);
        if ($request->expectsJson()) return $this->stateJson($attempt, $service);
        return \App\Support\PublicReference::redirect($attempt->status === 'active' ? 'member.quick-quizzes.take' : 'member.quick-quizzes.result', $attempt);
    }

    public function result(Request $request, QuickQuizAttempt $attempt, QuickQuizAttemptService $service, QuickQuizReviewService $review): Response|RedirectResponse
    {
        $this->owned($request,$attempt);
        $attempt=$service->read($attempt);
        if ($attempt->status==='active') return \App\Support\PublicReference::redirect('member.quick-quizzes.take',$attempt);
        // Legacy result URL still defaults to every locked answer. Both URLs share one view.
        $filter = $request->query('filter', 'semua');
        $data = $review->overview($attempt, (int) $request->user()->id, is_string($filter) ? $filter : 'semua');
        $fragment = $request->header('X-QQ-Review') === 'fragment';
        return response()->view($fragment ? 'member.quick-quizzes.partials.review' : 'member.quick-quizzes.result', $data)
            ->header('Cache-Control', 'private, no-store')
            ->header('X-Robots-Tag', 'noindex, nofollow, noarchive')
            ->header('Vary', 'X-QQ-Review');
    }

    public function history(Request $request): View
    {
        $pilot=app(\App\Services\PilotAccessService::class);
        $query=QuickQuizAttempt::query()->where('user_id',$request->user()->id)
            ->when($pilot->enabled(),fn($q)=>$pilot->scopeAttempts($q,$request->user()));
        $historyStatus=\App\Services\ParticipantCatalog::history($request,$query,['selesai'=>'completed','terhenti'=>'abandoned','berjalan'=>'active']);
        if ($historyStatus==='semua') $query->where('status','!=','active');
        $attempts=$query->with('version.quiz')->latest('id')->paginate(15)->withQueryString();
        $historyOptions=['semua'=>'Semua hasil','selesai'=>'Selesai','terhenti'=>'Terhenti','berjalan'=>'Sedang dikerjakan'];
        return view('member.quick-quizzes.history',compact('attempts','historyStatus','historyOptions'));
    }

}
