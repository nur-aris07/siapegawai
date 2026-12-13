<?php

namespace Tests\Fixtures;

use App\Models\{LearningClass, LearningMaterialProgress, QuickQuiz, QuickQuizAttempt, QuickQuizAttemptAnswer, TryoutPackage, User};
use App\Services\{MemberTryoutService, QuickQuizAttemptService, QuickQuizReviewService};

/** Synthetic dashboard scenarios; no external messages or payment. */
final class MemberDashboardFixture
{
    public static function participant(): User
    {
        return User::factory()->create(['role'=>'participant','status'=>'active']);
    }

    public static function finished(User $user, QuickQuiz $quiz): array
    {
        $version = $quiz->currentVersion;
        $items = $version->items()->get();
        $attempt = QuickQuizAttempt::query()->create([
            'user_id'=>$user->id,'quick_quiz_version_id'=>$version->id,'start_key'=>'f4-'.bin2hex(random_bytes(16)),
            'status'=>'completed','phase'=>'finished','current_index'=>$items->count()-1,'total_questions'=>$items->count(),
            'question_started_at'=>now()->subMinutes(4),'question_expires_at'=>now()->subMinutes(3),
            'last_seen_at'=>now(),'started_at'=>now()->subMinutes(4),'finished_at'=>now(),
            'correct_count'=>$items->count()-2,'score_percent'=>round(100*($items->count()-2)/$items->count(),2),
        ]);
        $answers = [];
        foreach ($items as $index => $item) {
            $answers[] = QuickQuizAttemptAnswer::query()->create([
                'quick_quiz_attempt_id'=>$attempt->id,'quick_quiz_version_item_id'=>$item->id,
                'status'=>$index === 1 ? 'timeout' : 'answered','answer_label'=>$index === 1 ? null : ($index >= 2 ? 'A' : 'B'),
                'is_correct'=>$index >= 2,'response_ms'=>800,'locked_at'=>now(),
            ]);
        }
        app(QuickQuizReviewService::class)->setReviewed($attempt, $answers[0], (int)$user->id, true);
        return [$attempt, $answers];
    }

    public static function active(User $user, QuickQuiz $quiz, TryoutPackage $cat): array
    {
        return [app(QuickQuizAttemptService::class)->start($user, $quiz, 'f4-'.bin2hex(random_bytes(16))),
            app(MemberTryoutService::class)->start($user, $cat)];
    }

    public static function classProgress(User $user, LearningClass $class): array
    {
        $materials = [];
        foreach ([1,2] as $i) {
            $materials[] = $class->materials()->create(['title'=>'Materi F4 '.$i,'content'=>'Materi sintetis QA.',
                'status'=>'published','sort_order'=>$i,'published_at'=>now()]);
        }
        LearningMaterialProgress::query()->create(['user_id'=>$user->id,'material_id'=>$materials[0]->id,'completed_at'=>now()]);
        return $materials;
    }
}
