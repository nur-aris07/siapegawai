<?php
namespace App\Http\Middleware;
use App\Support\PublicReference as Ref;
use Closure;
use Illuminate\Http\Request;
final class ResolvePublicReferenceInput
{
    public const FIELDS = [
        'member.tryouts.save' => ['item_id'=>['TryoutPackageItem',0]],
        'member.class-practices.save' => ['item_id'=>['ClassPracticeItem',0]],
        'member.quick-quizzes.answer' => ['item_id'=>['QuickQuizVersionItem',0]],
        'member.quick-quizzes.start' => ['expected_version'=>['QuickQuizVersion',0]],
        'admin.classes.material.store' => ['chapter_id'=>['ClassChapter',0]],
        'admin.classes.material.update' => ['chapter_id'=>['ClassChapter',0]],
        'admin.classes.material.revision.update' => ['chapter_id'=>['ClassChapter',0]],
        'admin.classes.enroll' => ['user_id'=>['User',0]],
        'admin.participants.plan' => ['member_plan_id'=>['MemberPlan',0]],
        'admin.packages.ordering.save' => ['order'=>['MemberPlan',255]],
        'questions.admin.media.reorder' => ['order'=>['QuestionVersionMedia',8]],
        'questions.admin.store' => ['topic_id'=>['Topic',0]],
        'questions.admin.update' => ['topic_id'=>['Topic',0], 'media_existing_ids'=>['QuestionVersionMedia',56]],
        'tryouts.admin.store' => ['version_ids'=>['QuestionVersion',100]],
        'tryouts.admin.update' => ['version_ids'=>['QuestionVersion',100]],
        'admin.quick-quizzes.store' => ['version_ids'=>['QuestionVersion',40]],
        'admin.quick-quizzes.update' => ['version_ids'=>['QuestionVersion',40]],
        'admin.class-practices.store' => ['version_ids'=>['QuestionVersion',100], 'material_id'=>['LearningMaterial',0]],
        'admin.class-practices.update' => ['version_ids'=>['QuestionVersion',100], 'material_id'=>['LearningMaterial',0]],
        'admin.bulk-assignment.preview' => ['version_ids'=>['QuestionVersion',100]],
        'admin.learning.content-access.save' => ['id'=>['@kind',0]],
        'admin.packages.content-access.save' => ['id'=>['@kind',0]],
        'admin.packages.store' => ['qq_ids'=>['QuickQuiz',100], 'cat_ids'=>['TryoutPackage',100], 'class_ids'=>['LearningClass',100]],
        'admin.packages.preview' => ['qq_ids'=>['QuickQuiz',100], 'cat_ids'=>['TryoutPackage',100], 'class_ids'=>['LearningClass',100]],
        'admin.packages.draft.update' => ['qq_ids'=>['QuickQuiz',100], 'cat_ids'=>['TryoutPackage',100], 'class_ids'=>['LearningClass',100]],
    ];
    public function handle(Request $request,Closure $next)
    {
        if (!Ref::enabled()) return $next($request);
        $fields=self::FIELDS[$request->route()?->getName()]??[];
        foreach($fields as $name=>[$type,$max]) {
            if(!$request->has($name)) continue;
            if($type==='@kind') $type=Ref::kind($request->input('kind'));
            if(!$type) continue; // existing kind validation rejects an unknown domain
            $value=$request->input($name);
            $request->merge([$name=>$max?Ref::inputArray($type,$value,$max):Ref::input($type,$value)]);
        }
        return $next($request);
    }
}
