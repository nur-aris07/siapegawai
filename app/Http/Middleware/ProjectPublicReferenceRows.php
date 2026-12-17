<?php
namespace App\Http\Middleware;
use App\Support\PublicReference as Ref;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\JsonResponse;

/** Exact per-endpoint browser projections; never expose joined models or nested raw arrays. */
final class ProjectPublicReferenceRows
{
    private const ROWS = [
        'admin.participants.index'=>['User','id',['name','email','status','created_at','detail_url']],
        'registration.index'=>['User','user_id',['reference_code','applicant_name','email','status','submitted_at','detail_url']],
        'questions.admin.index'=>['Question','id',['code','status','created_at','subject_code','topic_name','summary','active_version_number','pending_draft_version_number','detail_url']],
        'questions.qc.index'=>['Question','id',['code','version','qc','editorial','detail_url']],
        'tryouts.admin.index'=>['TryoutPackage','id',['code','name','duration_minutes','max_attempts','items_count','status','detail_url']],
        'admin.quick-quizzes.index'=>['QuickQuiz','id',['code','title','edition','status','detail_url']],
        'admin.packages.index'=>['MemberPlan','id',['code','name','title','tier','availability','is_archived','draft','url','published_version_id']],
        'admin.learning.content-access'=>['@kind','id',['title_display','code_display','status','entitlement_access','url']],
        'admin.packages.content-access'=>['@kind','id',['title_display','code_display','status','entitlement_access','url']],
        'admin.packages.requests'=>['PackageUpgradeRequest','id',['reference','participant_name','target_title','quote_display','status','created_display','url']],
        'admin.classes.monitoring.index'=>['User','user_id',['name','email','account_status','enrollment_status','completed_count','finished_attempts','best_score','latest_score','progress_percent','detail_url']],
    ];
    public function handle(Request $request,Closure $next)
    {
        $response=$next($request);
        $rule=self::ROWS[$request->route()?->getName()]??null;
        if (!$rule||!Ref::enabled()||!$response instanceof JsonResponse||$response->getStatusCode()!==200) return $response;
        $data=json_decode((string)$response->getContent(),true,512,JSON_THROW_ON_ERROR);
        if (!is_array($data)||!isset($data['data'])||!is_array($data['data'])) return $response;
        [$type,$key,$fields]=$rule;
        if($type==='@kind') $type=Ref::kind($request->query('kind','qq'));
        abort_unless($type,503);
        $rows=[];
        foreach($data['data'] as $row) {
            abort_unless(is_array($row),503);
            $out=array_intersect_key($row,array_flip($fields));
            if(isset($row[$key])) $out[$key]=Ref::value($type,$row[$key]);
            if(isset($out['published_version_id'])) $out['published_version_id']=Ref::value('MemberPlanVersion',$out['published_version_id']);
            $rows[]=$out;
        }
        $safe=array_intersect_key($data,array_flip(['draw','recordsTotal','recordsFiltered','statusCounts']));
        $safe['data']=$rows;
        $response->setData($safe);
        return $response;
    }
}
