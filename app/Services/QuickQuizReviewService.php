<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\QuickQuizAttempt;
use App\Models\QuickQuizAttemptAnswer;
use Illuminate\Support\Facades\DB;

/** Participant-owned, pinned, locked-answer review. GET queries are strictly read-only. */
final class QuickQuizReviewService
{
    public const FILTERS = ['perlu', 'salah', 'waktu_habis', 'ditinjau', 'semua'];

    public function ensureOwnedFinished(QuickQuizAttempt $attempt, int $userId): void
    {
        abort_unless((int) $attempt->user_id === $userId, 403);
        abort_unless(in_array($attempt->status, ['completed', 'abandoned'], true), 404);
    }

    public static function eligible(QuickQuizAttemptAnswer $answer): bool
    {
        return $answer->status === 'timeout'
            || ($answer->status === 'answered' && $answer->is_correct === false);
    }

    public static function kind(QuickQuizAttemptAnswer $answer): string
    {
        if ($answer->status === 'timeout') {
            return 'waktu_habis';
        }
        return $answer->status === 'answered' && $answer->is_correct === false ? 'salah' : 'benar';
    }

    public function overview(QuickQuizAttempt $attempt, int $userId, ?string $filter, bool $summaryOnly = false): array
    {
        $this->ensureOwnedFinished($attempt, $userId);
        $attempt->loadMissing('version.quiz');
        $selected = in_array($filter, self::FILTERS, true) ? $filter : 'perlu';

        // A saved answer is not enough: it must be locked AND belong to this pinned quiz version.
        $answers = $attempt->answers()->whereNotNull('locked_at')
            ->with($summaryOnly ? ['item'] : ['item.version.options', 'item.version.media'])
            ->get()->filter(fn (QuickQuizAttemptAnswer $answer) => $answer->item
                && (int) $answer->item->quick_quiz_version_id === (int) $attempt->quick_quiz_version_id)
            ->sortBy(fn (QuickQuizAttemptAnswer $answer) => (int) $answer->item->sort_order)
            ->values();
        $eligibleIds = $answers->filter(fn ($a) => self::eligible($a))->pluck('id')->all();
        $reviewed = [];
        if ($eligibleIds !== []) {
            $events = AuditLog::query()->where('actor_id', $userId)
                ->where('subject_type', QuickQuizAttemptAnswer::class)
                ->whereIn('subject_id', $eligibleIds)
                ->whereIn('action', ['member.qq_review.mark', 'member.qq_review.unmark'])
                ->whereIn('id', AuditLog::query()->where('actor_id', $userId)
                    ->where('subject_type', QuickQuizAttemptAnswer::class)
                    ->whereIn('subject_id', $eligibleIds)
                    ->whereIn('action', ['member.qq_review.mark', 'member.qq_review.unmark'])
                    ->groupBy('subject_id')->selectRaw('MAX(id)'))
                ->get(['subject_id', 'action']);
            foreach ($events as $event) {
                $reviewed[(int) $event->subject_id] = $event->action === 'member.qq_review.mark';
            }
        }

        $cards = $answers->map(function (QuickQuizAttemptAnswer $answer) use ($reviewed) {
            return [
                'answer' => $answer,
                'item' => $answer->item,
                'kind' => self::kind($answer),
                'eligible' => self::eligible($answer),
                'reviewed' => $reviewed[(int) $answer->id] ?? false,
            ];
        });
        $toReview = $cards->filter(fn ($row) => $row['eligible']);
        $reviewedCount = $toReview->filter(fn ($row) => $row['reviewed'])->count();
        $visible = $cards->filter(fn ($row) => match ($selected) {
            'salah' => $row['kind'] === 'salah',
            'waktu_habis' => $row['kind'] === 'waktu_habis',
            'ditinjau' => $row['eligible'] && $row['reviewed'],
            'semua' => true,
            default => $row['eligible'],
        })->values();

        // Use immutable snapshots, never live subject/topic masters.
        $topics = $toReview->groupBy(fn ($row) => (string) $row['item']->subject_code_snapshot.' | '
            .(string) $row['item']->subject_name_snapshot.' | '.(string) $row['item']->topic_name_snapshot)
            ->map(function ($rows) {
                $item = $rows->first()['item'];
                return [
                    'subject' => $item->subject_name_snapshot ?: $item->subject_code_snapshot,
                    'topic' => $item->topic_name_snapshot ?: 'Topik belum diberi nama',
                    'total' => $rows->count(),
                    'reviewed' => $rows->filter(fn ($row) => $row['reviewed'])->count(),
                ];
            })->values()->sort(fn ($a, $b) => ($b['total'] <=> $a['total'])
                ?: strcmp((string) $a['topic'], (string) $b['topic']))->values();

        return [
            'attempt' => $attempt,
            'filter' => $selected,
            'cards' => $visible,
            'topics' => $topics,
            'counts' => [
                'perlu' => $toReview->count(),
                'salah' => $toReview->filter(fn ($row) => $row['kind'] === 'salah')->count(),
                'waktu_habis' => $toReview->filter(fn ($row) => $row['kind'] === 'waktu_habis')->count(),
                'ditinjau' => $reviewedCount,
                'tersisa' => $toReview->count() - $reviewedCount,
                'semua' => $cards->count(),
            ],
        ];
    }

    /** Lock the answer row to serialize concurrent mark/unmark requests without a migration. */
    public function setReviewed(QuickQuizAttempt $attempt, QuickQuizAttemptAnswer $answer, int $userId, bool $mark): bool
    {
        $this->ensureOwnedFinished($attempt, $userId);

        return DB::transaction(function () use ($attempt, $answer, $userId, $mark) {
            $lockedAttempt = QuickQuizAttempt::query()->whereKey($attempt->id)->lockForUpdate()->firstOrFail();
            $this->ensureOwnedFinished($lockedAttempt, $userId);
            $lockedAnswer = QuickQuizAttemptAnswer::query()
                ->whereKey($answer->id)
                ->where('quick_quiz_attempt_id', $lockedAttempt->id)
                ->whereNotNull('locked_at')
                ->lockForUpdate()->firstOrFail();
            abort_unless(self::eligible($lockedAnswer), 422);
            $pinned = $lockedAttempt->version()->firstOrFail()->items()
                ->whereKey($lockedAnswer->quick_quiz_version_item_id)->exists();
            abort_unless($pinned, 404);

            $last = AuditLog::query()->where('actor_id', $userId)
                ->where('subject_type', QuickQuizAttemptAnswer::class)
                ->where('subject_id', $lockedAnswer->id)
                ->whereIn('action', ['member.qq_review.mark', 'member.qq_review.unmark'])
                ->orderByDesc('id')->lockForUpdate()->first();
            $current = $last?->action === 'member.qq_review.mark';
            if ($current === $mark) {
                return false;
            }
            AuditLog::query()->create([
                'actor_id' => $userId,
                'action' => $mark ? 'member.qq_review.mark' : 'member.qq_review.unmark',
                'subject_type' => QuickQuizAttemptAnswer::class,
                'subject_id' => $lockedAnswer->id,
                'before_summary' => ['reviewed' => $current],
                'after_summary' => [
                    'reviewed' => $mark,
                    'attempt_id' => (int) $lockedAttempt->id,
                    'question_version_item_id' => (int) $lockedAnswer->quick_quiz_version_item_id,
                ],
                'created_at' => now('UTC'),
            ]);
            return true;
        }, 3);
    }
}
