<?php
namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\ClassPractice;
use App\Models\ClassPracticeAttempt;
use App\Models\LearningClass;
use App\Services\ClassPracticeAttemptService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;
use App\Services\AssessmentReviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MemberClassPracticeController extends Controller
{
    private function eligible(Request $request, LearningClass $class, ClassPracticeAttemptService $service): void
    {
        $service->assertEnrolled((int)$class->id,(int)$request->user()->id);
    }

    private function scoped(LearningClass $class, ClassPractice $practice): void
    {
        abort_unless((int)$practice->class_id===(int)$class->id,404);
    }

    private function owned(Request $request, LearningClass $class, ClassPracticeAttempt $attempt): void
    {
        abort_unless((int)$attempt->user_id===(int)$request->user()->id,403);
        abort_unless((int)$attempt->practice->class_id===(int)$class->id,404);
    }

    public function index(Request $request, LearningClass $class, ClassPracticeAttemptService $service): View
    {
        $this->eligible($request,$class,$service);
        $practices=$class->practices()->where('status','published')->withCount('items')->orderBy('sort_order')->orderBy('id')->paginate(12,['*'],'practice_page')->withQueryString();
        $owned=ClassPracticeAttempt::query()->where('user_id',$request->user()->id)->whereHas('practice',fn($q)=>$q->where('class_id',$class->id));
        $query=clone $owned;
        $practiceFilter=$request->query('practice');
        if (\App\Support\PublicReference::enabled() && $practiceFilter!==null && $practiceFilter!=='') {
            $legacyQuery=\App\Support\PublicReference::mode()==='strict' && config('identifiers.legacy_history_reads')===true && is_string($practiceFilter) && ctype_digit($practiceFilter);
            $practiceFilter=\App\Support\PublicReference::id('ClassPractice',$practiceFilter,$legacyQuery);
            if($legacyQuery) $request->attributes->set('_sg_legacy_read',true);
            abort_unless($practiceFilter!==null,404);
            $practiceFilter=(string)$practiceFilter;
        }
        $practiceFilter=is_string($practiceFilter)&&ctype_digit($practiceFilter)?(int)$practiceFilter:null;
        if ($practiceFilter!==null) {
            abort_unless($class->practices()->whereKey($practiceFilter)->exists(),404);
            $query->where('class_practice_id',$practiceFilter);
        }
        $historyStatus=\App\Services\ParticipantCatalog::history($request,$query,['berjalan'=>'in_progress','selesai'=>'completed','waktu-habis'=>'timed_out']);
        $historyOptions=['semua'=>'Semua status','berjalan'=>'Sedang dikerjakan','selesai'=>'Selesai','waktu-habis'=>'Waktu habis'];
        $attempts=$query->with('practice:id,class_id,title,status')->latest('id')->paginate(12,['*'],'history_page')->withQueryString();
        $activeAttempts=(clone $owned)->whereIn('class_practice_id',$practices->getCollection()->modelKeys())->where('status','in_progress')->where('expires_at','>',now())
            ->latest('id')->get()->unique('class_practice_id')->keyBy('class_practice_id');
        $historyPractice=$practiceFilter===null?null:$class->practices()->findOrFail($practiceFilter);
        return view('member.class-practices.index',compact('class','practices','attempts','activeAttempts','historyStatus','historyOptions','historyPractice'));
    }

    public function show(Request $request, LearningClass $class, ClassPractice $practice, ClassPracticeAttemptService $service): View
    {
        $this->scoped($class,$practice);
        $this->eligible($request,$class,$service);
        abort_unless($practice->status==='published',404);
        $practice->loadCount('items');
        $owned=$practice->attempts()->where('user_id',$request->user()->id);
        $attemptCount=(clone $owned)->count();
        // Keep the existing start/resume behavior even when the active attempt is outside the preview.
        $hasActiveAttempt=(clone $owned)->where('status','in_progress')->exists();
        $attempts=$owned->latest('id')->limit(5)->get();
        return view('member.class-practices.show',compact('class','practice','attempts','attemptCount','hasActiveAttempt'));
    }

    public function start(Request $request, LearningClass $class, ClassPractice $practice, ClassPracticeAttemptService $service): RedirectResponse
    {
        $this->scoped($class,$practice);
        $attempt=$service->start($request->user(),$practice);
        return \App\Support\PublicReference::redirect('member.class-practices.take',[$class,$attempt]);
    }

    public function take(Request $request, LearningClass $class, ClassPracticeAttempt $attempt, ClassPracticeAttemptService $service): View|RedirectResponse
    {
        $this->owned($request,$class,$attempt);
        $this->eligible($request,$class,$service);
        $attempt=$service->expire($attempt);
        if ($attempt->status!=='in_progress') return \App\Support\PublicReference::redirect('member.class-practices.result',[$class,$attempt]);
        $attempt->load('practice');
        $items=$attempt->practice->items()->with(['version.options','version.media'])->get();
        $answers=$attempt->answers()->get()->keyBy('class_practice_item_id');
        return view('member.class-practices.take',compact('class','attempt','items','answers'));
    }

    public function save(Request $request, LearningClass $class, ClassPracticeAttempt $attempt, ClassPracticeAttemptService $service): JsonResponse
    {
        $this->owned($request,$class,$attempt);
        $this->eligible($request,$class,$service);
        $data=$request->validate([
            'item_id'=>['required','integer'],
            'answer'=>['present','nullable','string','in:A,B,C,D,E'],
            'flagged'=>['required','boolean'],
        ]);
        $result=$service->save($attempt,(int)$data['item_id'],$data['answer']??null,(bool)$data['flagged']);
        if ($result['closed']) return response()->json([
            'message'=>'Sesi latihan sudah selesai.','result_url'=>\App\Support\PublicReference::url('member.class-practices.result',[$class,$attempt]),
        ],409);
        return response()->json(['saved'=>true,'answered'=>$result['answered']]);
    }

    public function submit(Request $request, LearningClass $class, ClassPracticeAttempt $attempt, ClassPracticeAttemptService $service): RedirectResponse
    {
        $this->owned($request,$class,$attempt);
        $this->eligible($request,$class,$service);
        $service->submit($attempt);
        return \App\Support\PublicReference::redirect('member.class-practices.result',[$class,$attempt])->with('success','Jawaban Latihan Kelas dikumpulkan.');
    }

    public function result(Request $request, LearningClass $class, ClassPracticeAttempt $attempt, ClassPracticeAttemptService $service, AssessmentReviewService $review): Response|RedirectResponse
    {
        $this->owned($request,$class,$attempt);
        $this->eligible($request,$class,$service);
        $attempt=$service->expire($attempt);
        if ($attempt->status==='in_progress') return \App\Support\PublicReference::redirect('member.class-practices.take',[$class,$attempt]);
        $filter = $request->query('filter'); $topic = $request->query('topic');
        $data = $review->overview($attempt,(int)$request->user()->id,(int)$class->id,is_string($filter) ? $filter : 'semua',is_string($topic) ? $topic : null);
        $data['class'] = $class; $data['routePrefix'] = 'member.class-practices'; $data['routeParams'] = ['class'=>$class,'attempt'=>$attempt];
        return response()->view('member.class-practices.result',$data)->header('Cache-Control','private, no-store')->header('X-Robots-Tag','noindex, nofollow, noarchive');
    }
}
