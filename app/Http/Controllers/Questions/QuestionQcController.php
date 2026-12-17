<?php
namespace App\Http\Controllers\Questions;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Services\QuestionQcService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Pagination\LengthAwarePaginator;
use Yajra\DataTables\Facades\DataTables;
use App\Models\AuditLog;
use App\Models\QuestionVersion;
use Illuminate\Validation\Rule;
use App\Models\Topic;

final class QuestionQcController extends Controller
{
    public function index(Request $request, QuestionQcService $qc)
    {
        Gate::authorize('viewAny',Question::class);
        $statuses=['UNREVIEWED','NEEDS_REVISION','REVIEWED_INTERNAL','STALE'];
        $filters=\Illuminate\Support\Facades\Validator::make(array_replace($request->all(),['topic_id'=>\App\Support\PublicReference::input('Topic',$request->query('topic_id'))]),[
            'code'=>['nullable','string','max:48','regex:/^[A-Za-z0-9-]*$/D'],
            'topic_id'=>['nullable','integer','min:1'],
            'qc_status'=>['nullable',Rule::in($statuses)],
            'length'=>['nullable','integer',Rule::in([15,30,50])],
            'start'=>['nullable','integer','min:0','max:10000000'],
            'draw'=>['nullable','integer','min:0','max:2147483647'],
            'sort'=>['nullable',Rule::in(['code','version','qc','editorial'])],
            'direction'=>['nullable',Rule::in(['asc','desc'])],
            'page'=>['nullable','integer','min:1','max:1000000'],
        ])->validate();
        $code=strtoupper(trim((string)($filters['code']??'')));
        $topicId=isset($filters['topic_id'])?(int)$filters['topic_id']:null;
        $status=$filters['qc_status']??'';
        $length=(int)($filters['length']??15);
        $sort=$filters['sort']??'code';$direction=$filters['direction']??'asc';
        $counts=array_fill_keys($statuses,0);
        $rows=collect();
        // QC STALE depends on a live canonical content/media digest. Never replace it
        // with a cached enum. Bound Eloquent hydration and batch latest audit reads.
        Question::query()->with(['latestVersion.options','latestVersion.media'])
            ->when($code!=='',fn($q)=>$q->where('code','like','%'.$code.'%'))
            ->when($topicId,fn($q)=>$q->where('topic_id',$topicId))
            ->chunkById(100,function($chunk)use($qc,&$counts,$rows){
                $ids=$chunk->pluck('latestVersion.id')->filter()->all();
                $events=AuditLog::query()->whereIn('id',AuditLog::query()->selectRaw('MAX(id)')->where('subject_type',QuestionVersion::class)->where('action','question.qc_internal_review')->whereIn('subject_id',$ids)->groupBy('subject_id'))->get()->keyBy('subject_id');
                foreach($chunk as $question){
                    $version=$question->latestVersion;
                    $state=$version?$qc->snapshotFromEvent($version,$events->get($version->id))['status']:'UNREVIEWED';
                    if(!isset($counts[$state]))$state='UNREVIEWED';
                    $counts[$state]++;
                    $rows->push(['id'=>$question->id,'code'=>$question->code,'version'=>$version?->version_number,'qc'=>$state,'editorial'=>$version?->review_status??'','detail_url'=>\App\Support\PublicReference::url('questions.qc.show',$question,false)]);
                }
            });
        $total=$rows->count();
        if($status!=='')$rows=$rows->where('qc',$status)->values();
        $rows=$rows->sortBy([[$sort,$direction],['id','asc']])->values();
        if($request->ajax() && $request->has('draw')) {
            // Exact computed status and order are applied on the server; Yajra handles
            // the DataTables draw envelope. Expose plain JSON only to textContent.
            $matches=$rows->count();
            $slice=$rows->slice((int)($filters['start']??0),$length)->values();
            $request->query->replace(['draw'=>(int)$filters['draw'],'start'=>(int)($filters['start']??0),'search'=>['value'=>'','regex'=>false],'columns'=>[],'order'=>[],'length'=>$length]);
            return DataTables::collection($slice)->skipPaging()->setTotalRecords($total)->setFilteredRecords($matches)
                ->escapeColumns([])->with('statusCounts',$counts)->toJson();
        }
        $page=(int)($filters['page']??1);
        $questions=new LengthAwarePaginator($rows->forPage($page,$length)->values(),$rows->count(),$length,$page,['path'=>$request->url(),'query'=>$request->except('page')]);
        $topics=Topic::query()->where('status','active')->orderBy('name')->get(['id','name']);
        return view('questions.admin.qc-index',compact('questions','topics','code','topicId','status','counts','length','sort','direction'));
    }

    public function show(Question $question,QuestionQcService $qc)
    {
        Gate::authorize('view',$question);
        $version=$question->versions()->with(['options','media'])->orderByDesc('version_number')->firstOrFail();
        $review=$qc->snapshot($version);
        $history=AuditLog::query()->where('subject_type',QuestionVersion::class)->where('subject_id',$version->id)->where('action','question.qc_internal_review')->latest('id')->limit(10)->get();
        return view('questions.admin.qc-show',compact('question','version','review','history'));
    }

    public function mark(Request $request,Question $question,QuestionQcService $qc): RedirectResponse
    {
        Gate::authorize('update',$question);
        $input=$request->validate(['hash'=>['required','regex:/^[a-f0-9]{64}$/D'],
            'decision'=>['required','in:REVIEWED_INTERNAL,NEEDS_REVISION'], 'notes'=>['nullable','string','max:500']]);
        $qc->mark($question,$request->user(),$input['hash'],$input['decision'],$input['notes']??null);
        return \App\Support\PublicReference::redirect('questions.qc.show',$question)->with('success','Catatan QC internal telah tersimpan untuk hash versi ini. Bukan approval akademik atau hak media.');
    }
}
