<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

/** Explicit external reference boundary. Never substitute the internal primary key. */
final class PublicReference
{
    public const TABLES = [
        'User' => 'users',
        'MemberPlan' => 'member_plans',
        'MemberPlanVersion' => 'member_plan_versions',
        'PackageUpgradeRequest' => 'package_upgrade_requests',
        'LearningClass' => 'classes',
        'ClassChapter' => 'class_chapters',
        'LearningMaterial' => 'learning_materials',
        'LearningMaterialVersion' => 'learning_material_versions',
        'LearningMaterialMedia' => 'learning_material_media',
        'ClassPractice' => 'class_practices',
        'ClassPracticeAttempt' => 'class_practice_attempts',
        'ClassPracticeItem' => 'class_practice_items',
        'TryoutPackage' => 'tryout_packages',
        'TryoutAttempt' => 'tryout_attempts',
        'TryoutPackageItem' => 'tryout_package_items',
        'QuickQuiz' => 'quick_quizzes',
        'QuickQuizVersion' => 'quick_quiz_versions',
        'QuickQuizVersionItem' => 'quick_quiz_version_items',
        'QuickQuizAttempt' => 'quick_quiz_attempts',
        'QuickQuizAttemptAnswer' => 'quick_quiz_attempt_answers',
        'Question' => 'questions',
        'QuestionVersion' => 'question_versions',
        'QuestionVersionMedia' => 'question_version_media',
        'Subject' => 'subjects',
        'Topic' => 'topics',
        'AccountEmailOutbox' => 'account_email_outbox',
    ];
    public const ROUTES = [
        'member.packages.request.store' => ['plan' => 'MemberPlan'],
        'member.packages.request.receipt' => ['upgrade' => 'PackageUpgradeRequest'],
        'member.packages.request' => ['upgrade' => 'PackageUpgradeRequest'],
        'member.classes.show' => ['class' => 'LearningClass'],
        'member.classes.material.media.pdf' => ['class' => 'LearningClass', 'material' => 'LearningMaterial', 'media' => 'LearningMaterialMedia'],
        'member.classes.material.complete' => ['class' => 'LearningClass', 'material' => 'LearningMaterial'],
        'member.class-practices.index' => ['class' => 'LearningClass'],
        'member.class-practices.media' => ['class' => 'LearningClass', 'attempt' => 'ClassPracticeAttempt', 'item' => 'ClassPracticeItem', 'media' => 'QuestionVersionMedia'],
        'member.class-practices.take' => ['class' => 'LearningClass', 'attempt' => 'ClassPracticeAttempt'],
        'member.class-practices.save' => ['class' => 'LearningClass', 'attempt' => 'ClassPracticeAttempt'],
        'member.class-practices.submit' => ['class' => 'LearningClass', 'attempt' => 'ClassPracticeAttempt'],
        'member.class-practices.result' => ['class' => 'LearningClass', 'attempt' => 'ClassPracticeAttempt'],
        'member.class-practices.review' => ['class' => 'LearningClass', 'attempt' => 'ClassPracticeAttempt'],
        'member.class-practices.review.state' => ['class' => 'LearningClass', 'attempt' => 'ClassPracticeAttempt', 'item' => 'ClassPracticeItem'],
        'member.class-practices.show' => ['class' => 'LearningClass', 'practice' => 'ClassPractice'],
        'member.class-practices.start' => ['class' => 'LearningClass', 'practice' => 'ClassPractice'],
        'member.quick-quizzes.media' => ['attempt' => 'QuickQuizAttempt', 'item' => 'QuickQuizVersionItem', 'media' => 'QuestionVersionMedia'],
        'member.quick-quizzes.take' => ['attempt' => 'QuickQuizAttempt'],
        'member.quick-quizzes.answer' => ['attempt' => 'QuickQuizAttempt'],
        'member.quick-quizzes.next' => ['attempt' => 'QuickQuizAttempt'],
        'member.quick-quizzes.result' => ['attempt' => 'QuickQuizAttempt'],
        'member.quick-quizzes.review' => ['attempt' => 'QuickQuizAttempt'],
        'member.quick-quizzes.review.mark' => ['attempt' => 'QuickQuizAttempt', 'answer' => 'QuickQuizAttemptAnswer'],
        'member.quick-quizzes.review.unmark' => ['attempt' => 'QuickQuizAttempt', 'answer' => 'QuickQuizAttemptAnswer'],
        'member.quick-quizzes.show' => ['quiz' => 'QuickQuiz'],
        'member.quick-quizzes.start' => ['quiz' => 'QuickQuiz'],
        'member.tryouts.start' => ['package' => 'TryoutPackage'],
        'member.tryouts.media' => ['attempt' => 'TryoutAttempt', 'item' => 'TryoutPackageItem', 'media' => 'QuestionVersionMedia'],
        'member.tryouts.take' => ['attempt' => 'TryoutAttempt'],
        'member.tryouts.save' => ['attempt' => 'TryoutAttempt'],
        'member.tryouts.submit' => ['attempt' => 'TryoutAttempt'],
        'member.tryouts.result' => ['attempt' => 'TryoutAttempt'],
        'member.tryouts.review' => ['attempt' => 'TryoutAttempt'],
        'member.tryouts.review.state' => ['attempt' => 'TryoutAttempt', 'item' => 'TryoutPackageItem'],
        'admin.classes.edit' => ['class' => 'LearningClass'],
        'admin.classes.monitoring.index' => ['class' => 'LearningClass'],
        'admin.classes.monitoring.show' => ['class' => 'LearningClass', 'user' => 'User'],
        'admin.classes.update' => ['class' => 'LearningClass'],
        'admin.classes.chapters.store' => ['class' => 'LearningClass'],
        'admin.classes.media.pdf' => ['class' => 'LearningClass', 'material' => 'LearningMaterial'],
        'admin.classes.media.video' => ['class' => 'LearningClass', 'material' => 'LearningMaterial'],
        'admin.classes.media.remove' => ['class' => 'LearningClass', 'material' => 'LearningMaterial', 'media' => 'LearningMaterialMedia'],
        'admin.classes.media.download' => ['class' => 'LearningClass', 'material' => 'LearningMaterial', 'media' => 'LearningMaterialMedia'],
        'admin.classes.material.store' => ['class' => 'LearningClass'],
        'admin.classes.material.update' => ['class' => 'LearningClass', 'material' => 'LearningMaterial'],
        'admin.classes.material.publish' => ['class' => 'LearningClass', 'material' => 'LearningMaterial'],
        'admin.classes.material.revision.start' => ['class' => 'LearningClass', 'material' => 'LearningMaterial'],
        'admin.classes.material.revision.update' => ['class' => 'LearningClass', 'material' => 'LearningMaterial'],
        'admin.classes.material.revision.publish' => ['class' => 'LearningClass', 'material' => 'LearningMaterial'],
        'admin.classes.enroll' => ['class' => 'LearningClass'],
        'admin.classes.revoke' => ['class' => 'LearningClass', 'user' => 'User'],
        'admin.class-practices.index' => ['class' => 'LearningClass'],
        'admin.class-practices.search' => ['class' => 'LearningClass'],
        'admin.class-practices.create' => ['class' => 'LearningClass'],
        'admin.class-practices.store' => ['class' => 'LearningClass'],
        'admin.class-practices.edit' => ['class' => 'LearningClass', 'practice' => 'ClassPractice'],
        'admin.class-practices.update' => ['class' => 'LearningClass', 'practice' => 'ClassPractice'],
        'admin.class-practices.publish' => ['class' => 'LearningClass', 'practice' => 'ClassPractice'],
        'admin.class-practices.archive' => ['class' => 'LearningClass', 'practice' => 'ClassPractice'],
        'admin.quick-quizzes.edit' => ['quiz' => 'QuickQuiz'],
        'admin.quick-quizzes.update' => ['quiz' => 'QuickQuiz'],
        'admin.quick-quizzes.revision.start' => ['quiz' => 'QuickQuiz'],
        'admin.quick-quizzes.publish' => ['quiz' => 'QuickQuiz'],
        'admin.quick-quizzes.archive' => ['quiz' => 'QuickQuiz'],
        'admin.qq-quota.update' => ['plan' => 'MemberPlan'],
        'admin.packages.requests.receipt' => ['upgrade' => 'PackageUpgradeRequest'],
        'admin.packages.requests.decide' => ['upgrade' => 'PackageUpgradeRequest'],
        'admin.packages.show' => ['plan' => 'MemberPlan'],
        'admin.packages.preview' => ['plan' => 'MemberPlan'],
        'admin.packages.draft.update' => ['plan' => 'MemberPlan'],
        'admin.packages.revision' => ['plan' => 'MemberPlan'],
        'admin.packages.publish' => ['plan' => 'MemberPlan'],
        'admin.packages.discard' => ['plan' => 'MemberPlan'],
        'admin.packages.availability' => ['plan' => 'MemberPlan'],
        'admin.account-emails.retry' => ['outbox' => 'AccountEmailOutbox'],
        'admin.account-emails.resend' => ['outbox' => 'AccountEmailOutbox'],
        'admin.participants.invitation.resend' => ['user' => 'User'],
        'pilot.revoke' => ['user' => 'User'],
        'admin.participants.show' => ['user' => 'User'],
        'admin.participants.plan' => ['user' => 'User'],
        'admin.participants.status' => ['user' => 'User'],
        'admin.administrators.show' => ['user'=>'User'],
        'admin.administrators.resend' => ['user'=>'User'],
        'admin.administrators.status' => ['user'=>'User'],
        'registration.show' => ['user' => 'User'],
        'registration.decide' => ['user' => 'User'],
        'admin.bulk-assignment.search' => ['target' => '@domain'],
        'admin.bulk-assignment.preview' => ['target' => '@domain'],
        'admin.bulk-assignment.confirm' => ['target' => '@domain'],
        'questions.qc.show' => ['question' => 'Question'],
        'questions.qc.mark' => ['question' => 'Question'],
        'questions.admin.edit' => ['question' => 'Question'],
        'questions.admin.update' => ['question' => 'Question'],
        'questions.admin.publish' => ['question' => 'Question'],
        'questions.admin.discard-draft' => ['question' => 'Question'],
        'questions.admin.archive' => ['question' => 'Question'],
        'questions.admin.start-revision' => ['question' => 'Question'],
        'questions.admin.media.upload' => ['question' => 'Question'],
        'questions.admin.media.reorder' => ['question' => 'Question'],
        'questions.admin.media.detach' => ['question' => 'Question', 'media' => 'QuestionVersionMedia'],
        'questions.admin.media.metadata' => ['question' => 'Question', 'media' => 'QuestionVersionMedia'],
        'questions.admin.media.preview' => ['question' => 'Question', 'media' => 'QuestionVersionMedia'],
        'subjects.admin.show' => ['subject' => 'Subject'],
        'subjects.admin.update' => ['subject' => 'Subject'],
        'subjects.admin.destroy' => ['subject' => 'Subject'],
        'subjects.admin.topics.store' => ['subject' => 'Subject'],
        'subjects.admin.topics.update' => ['topic' => 'Topic'],
        'subjects.admin.topics.destroy' => ['topic' => 'Topic'],
        'tryouts.admin.edit' => ['package' => 'TryoutPackage'],
        'tryouts.admin.update' => ['package' => 'TryoutPackage'],
        'tryouts.admin.publish' => ['package' => 'TryoutPackage'],
        'tryouts.admin.archive' => ['package' => 'TryoutPackage'],
    ];
    private const HISTORY_READS = [
        'member.tryouts.take', 'member.tryouts.result', 'member.tryouts.review',
        'member.class-practices.take', 'member.class-practices.result', 'member.class-practices.review',
        'member.quick-quizzes.take', 'member.quick-quizzes.result', 'member.quick-quizzes.review',
        'member.packages.request', 'member.classes.show', 'member.class-practices.show',
        'member.class-practices.index',
    ];
    private const QUERY = [
        'member.class-practices.index' => ['practice'=>'ClassPractice'],
        'admin.classes.edit' => ['material'=>'LearningMaterial'],
        'questions.qc.index' => ['topic_id'=>'Topic'],
        'admin.packages.requests' => ['request'=>'PackageUpgradeRequest'],
        'admin.learning.content-access' => ['edit'=>'@kind'],
        'admin.packages.content-access' => ['edit'=>'@kind'],
    ];
    public static function mode(): string
    {
        $mode = config('identifiers.mode', 'legacy');
        abort_unless(in_array($mode, ['legacy','transition','strict'], true), 503);
        if ($mode !== 'legacy') abort_unless(config('identifiers.schema_ready') === true, 503);
        return $mode;
    }
    public static function enabled(): bool { return self::mode() !== 'legacy'; }
    public static function isUuid(mixed $value): bool
    {
        return is_string($value) && preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/D', $value) === 1;
    }
    public static function uuid(): string { return strtolower((string) Str::uuid()); }
    public static function kind(mixed $kind): ?string
    {
        return match ($kind) { 'cat'=>'TryoutPackage', 'qq'=>'QuickQuiz', 'class','kelas'=>'LearningClass', default=>null };
    }
    private static function domain(mixed $domain): ?string
    {
        return match ($domain) { 'cat'=>'TryoutPackage','qq'=>'QuickQuiz','kelas'=>'ClassPractice',default=>null };
    }
    private static function numeric(mixed $value): bool
    {
        return (is_int($value) || is_string($value)) && preg_match('/^[1-9][0-9]{0,18}$/D', (string)$value) === 1
            && (string)(int)$value === (string)$value;
    }
    private static function table(string $type): string
    {
        return self::TABLES[$type] ?? throw new \LogicException('Unknown public reference type');
    }
    private static function assertExpanded(string $type): void
    {
        $table=self::table($type);
        $verified=request()->attributes->get('_sg_ref_schema',[]);
        if (isset($verified[$table])) return;
        abort_unless(\Illuminate\Support\Facades\Schema::hasColumn($table,'public_id'),503);
        $verified[$table]=true;
        request()->attributes->set('_sg_ref_schema',$verified);
    }
    /** Server-generated output only. Unknown or missing mapping must never fall back to a numeric ID. */
    public static function value(Model|string $resource, mixed $id = null): int|string|null
    {
        $type = $resource instanceof Model ? class_basename($resource) : $resource;
        $key = $resource instanceof Model ? $resource->getKey() : $id;
        if ($key === null || $key === '') return null;
        if (!self::enabled()) return $key;
        self::assertExpanded($type);
        if (self::isUuid($key)) return $key;
        abort_unless(self::numeric($key), 503);
        $ref = $resource instanceof Model ? $resource->getAttribute('public_id') : null;
        if (!self::isUuid($ref)) {
            $cache = request()->attributes->get('_sg_ref_output', []);
            $cacheKey = $type.':'.$key;
            $ref = $cache[$cacheKey] ?? DB::table(self::table($type))->where('id',$key)->value('public_id');
            if (self::isUuid($ref)) { $cache[$cacheKey]=$ref; request()->attributes->set('_sg_ref_output',$cache); }
        }
        abort_unless(self::isUuid($ref),503);
        return $ref;
    }
    /** Resolve only the expected table. Object permission stays with the existing controller/service. */
    public static function id(string $type, mixed $value, bool $allowLegacy = false): ?int
    {
        $mode=self::mode();
        if (self::numeric($value) && ($mode==='legacy'||$mode==='transition'||$allowLegacy)) return (int)$value;
        if ($mode==='legacy'||!self::isUuid($value)) return null;
        self::assertExpanded($type);
        $id=DB::table(self::table($type))->where('public_id',$value)->value('id');
        return $id===null?null:(int)$id;
    }
    /** For existing validators: preserve missing/nullable fields; invalid values never become a usable ID. */
    public static function input(string $type, mixed $value): mixed
    {
        if (!self::enabled() || $value===null || $value==='') return $value;
        return self::id($type,$value) ?? '__invalid_reference__';
    }
    public static function restored(string $type,mixed $value): int|string|null
    {
        if (!self::enabled()) return self::numeric($value)?$value:null;
        if (self::isUuid($value)) return $value;
        if (!self::numeric($value)) return null;
        $ref=DB::table(self::table($type))->where('id',$value)->value('public_id');
        return self::isUuid($ref)?$ref:null;
    }
    public static function inputArray(string $type, mixed $values, int $max): mixed
    {
        if (!self::enabled()||!is_array($values)) return $values;
        if (count($values)>$max) return $values; // existing maximum validation rejects the entire request
        self::assertExpanded($type);
        $refs=array_values(array_filter($values,fn($v)=>self::isUuid($v)));
        $ids=DB::table(self::table($type))->whereIn('public_id',array_unique($refs))->pluck('id','public_id');
        return array_map(fn($v)=>self::isUuid($v)?(isset($ids[$v])?(int)$ids[$v]:'__invalid_reference__'):self::input($type,$v),$values);
    }
    public static function bind(string $key, mixed $value, $route): mixed
    {
        $type=self::ROUTES[$route->getName()][$key]??null;
        if (!$type) return $value;
        if ($type==='@domain') $type=self::domain($route->parameter('domain'));
        abort_unless($type,404);
        $legacyRead=self::mode()==='strict' && request()->isMethod('GET') && config('identifiers.legacy_history_reads')===true
            && in_array($route->getName(),self::HISTORY_READS,true);
        if (!self::enabled()) {
            // Preserve ordinary binding behavior, while scalar item/target routes remain numeric.
            if (in_array($key,['item','target'],true)||str_ends_with((string)$route->getName(),'.media')) abort_unless(self::numeric($value),404);
            return $value;
        }
        $id=self::id($type,$value,$legacyRead);
        abort_unless($id!==null,404);
        if ($legacyRead && self::numeric($value)) request()->attributes->set('_sg_legacy_read',true);
        return $id;
    }
    /** Named route arguments are converted by the exact route registry, including typed query filters. */
    public static function parameters(string $name, mixed $parameters = []): mixed
    {
        if (!self::enabled()) return $parameters;
        $mapping=self::ROUTES[$name]??[]; $query=self::QUERY[$name]??[];
        if (!$mapping&&!$query) return $parameters;
        $args=is_array($parameters)?$parameters:[$parameters];
        $route=Route::getRoutes()->getByName($name);
        $names=$route?->parameterNames()??[];
        $pos=0;
        $named=$args;
        foreach($args as $k=>$v) if (is_int($k)) {
            while(isset($names[$pos])&&array_key_exists($names[$pos],$args)) $pos++;
            if(isset($names[$pos])) $named[$names[$pos++]]=$v;
        }
        $pos=0;
        foreach($args as $k=>$v) {
            if (is_int($k)) {
                while(isset($names[$pos])&&array_key_exists($names[$pos],$args)) $pos++;
                $param=$names[$pos++]??null;
            } else $param=$k;
            $type=$mapping[$param]??$query[$param]??null;
            if (!$type||$v===null||$v==='') continue;
            if ($type==='@domain') $type=self::domain($named['domain']??null);
            if ($type==='@kind') $type=self::kind($named['kind']??'qq');
            abort_unless($type,503);
            if($v instanceof Model) {
                abort_unless(class_basename($v)===$type,503);
                $args[$k]=self::value($v);
            } else $args[$k]=self::value($type,$v);
        }
        return $args;
    }
    public static function url(string $name, mixed $parameters=[], bool $absolute=true): string
    {
        return route($name,self::parameters($name,$parameters),$absolute);
    }
    public static function redirect(string $name,mixed $parameters=[],int $status=302,array $headers=[]): RedirectResponse
    {
        return redirect()->route($name,self::parameters($name,$parameters),$status,$headers);
    }
}
