<?php

namespace App\Services;

use App\Models\{AuditLog, ClassPracticeAttempt, TryoutAttempt};
use Illuminate\Support\Facades\DB;

/** Read-only pinned review projection and idempotent per-attempt/item marks. */
final class AssessmentReviewService
{
    public const FILTERS = ['tersisa', 'salah', 'kosong', 'ditinjau', 'semua'];
    private const MARK = 'member.assessment_review.mark';
    private const UNMARK = 'member.assessment_review.unmark';

    public function authorize(TryoutAttempt|ClassPracticeAttempt $attempt, int $userId, ?int $classId = null, bool $lock = false): void
    {
        abort_unless((int) $attempt->user_id === $userId, 403);
        abort_unless(in_array($attempt->status, ['completed', 'timed_out'], true) && $attempt->finished_at !== null, 404);
        if ($attempt instanceof ClassPracticeAttempt) {
            abort_unless($classId !== null && (int) $attempt->practice->class_id === $classId, 404);
            app(MemberEntitlementService::class)->assertClassAccess($classId, $userId, $lock);
        } else {
            abort_unless($classId === null, 404);
        }
    }

    private function events(TryoutAttempt|ClassPracticeAttempt $attempt, int $userId)
    {
        return AuditLog::query()->where('actor_id', $userId)
            ->where('subject_type', $attempt::class)->where('subject_id', $attempt->id)
            ->whereIn('action', [self::MARK, self::UNMARK]);
    }

    private function states(TryoutAttempt|ClassPracticeAttempt $attempt, int $userId, bool $lock = false): array
    {
        $states = [];
        // The existing audit index covers subject type + attempt ID. No live question master data.
        $query = $this->events($attempt, $userId)->orderBy('id');
        if ($lock) $query->lockForUpdate();
        foreach ($query->cursor() as $event) {
            $itemId = $event->after_summary['item_id'] ?? null;
            $versionId = $event->after_summary['version_id'] ?? null;
            if (is_int($itemId) && is_int($versionId)) {
                $states[$itemId.':'.$versionId] = $event->action === self::MARK;
            }
        }
        return $states;
    }

    private function kind($item, $answer): string
    {
        // Match the existing CAT and class scoring engines (one correct label).
        $key = $item->version?->options?->firstWhere('is_correct', true)?->label;
        if ($key === null) return 'unavailable';
        $label = $answer?->answer_label;
        return $label === null || $label === '' ? 'kosong' : ($label === $key ? 'benar' : 'salah');
    }

    public function overview(TryoutAttempt|ClassPracticeAttempt $attempt, int $userId, ?int $classId = null, ?string $filter = null, ?string $topic = null, bool $summaryOnly = false): array
    {
        $this->authorize($attempt, $userId, $classId);
        $cat = $attempt instanceof TryoutAttempt;
        $parent = $cat ? $attempt->package : $attempt->practice;
        $items = $parent->items()->with($summaryOnly ? ['version.options'] : ['version.options', 'version.media', 'version.question'])->get();
        $answers = $attempt->answers()->get()->keyBy($cat ? 'tryout_package_item_id' : 'class_practice_item_id');
        $states = $this->states($attempt, $userId);
        $cards = $items->map(function ($item) use ($answers, $states) {
            $answer = $answers->get($item->id);
            $kind = $this->kind($item, $answer);
            $eligible = in_array($kind, ['salah', 'kosong'], true);
            $topicKey = hash('sha256', json_encode([$item->subject_id_snapshot, $item->subject_code_snapshot, $item->subject_name_snapshot, $item->topic_id_snapshot, $item->topic_name_snapshot], JSON_THROW_ON_ERROR));
            return ['item'=>$item, 'answer'=>$answer, 'kind'=>$kind, 'eligible'=>$eligible,
                'reviewed'=>$eligible && ($states[$item->id.':'.$item->question_version_id] ?? false), 'topic_key'=>$topicKey];
        });
        // Read-only subject projection across ALL pinned items, independent of review filters.
        $subjectRows = $summaryOnly ? collect() : $cards->groupBy(fn ($row) => json_encode([$row['item']->subject_code_snapshot, $row['item']->subject_name_snapshot], JSON_THROW_ON_ERROR))->map(function ($rows) {
            $pin = $rows->first()['item'];
            return ['code'=>$pin->subject_code_snapshot ?: '—', 'name'=>$pin->subject_name_snapshot ?: 'Materi', 'total'=>$rows->count(),
                'correct'=>$rows->where('kind','benar')->count(), 'wrong'=>$rows->where('kind','salah')->count(), 'empty'=>$rows->where('kind','kosong')->count(), 'unavailable'=>$rows->where('kind','unavailable')->count()];
        })->values();
        $needed = $cards->filter(fn ($row) => $row['eligible']);
        $done = $needed->filter(fn ($row) => $row['reviewed'])->count();
        $topics = $needed->groupBy('topic_key')->map(function ($rows, $key) {
            $item = $rows->first()['item'];
            return ['key'=>$key, 'subject'=>$item->subject_name_snapshot ?: ($item->subject_code_snapshot ?: 'Materi'),
                'topic'=>$item->topic_name_snapshot ?: 'Topik belum diberi nama', 'total'=>$rows->count(),
                'reviewed'=>$rows->filter(fn ($row) => $row['reviewed'])->count()];
        })->values()->sort(fn ($a,$b) => ($b['total']-$b['reviewed']) <=> ($a['total']-$a['reviewed']) ?: strcmp($a['topic'],$b['topic']))->values();
        $selected = in_array($filter, self::FILTERS, true) ? $filter : 'tersisa';
        $topic = $topics->contains('key', $topic) ? $topic : null;
        $visible = $cards->filter(fn ($row) => ($topic === null || $row['topic_key'] === $topic) && match ($selected) {
            'salah', 'kosong' => $row['kind'] === $selected,
            'ditinjau' => $row['reviewed'],
            'semua' => true,
            default => $row['eligible'] && !$row['reviewed'],
        })->values();
        return ['attempt'=>$attempt, 'domain'=>$cat ? 'cat' : 'class', 'classId'=>$classId, 'title'=>$cat ? $parent->name : $parent->title,
            'filter'=>$selected, 'topic'=>$topic, 'cards'=>$visible, 'topics'=>$topics, 'subjectRows'=>$subjectRows, 'counts'=>[
                'perlu'=>$needed->count(), 'ditinjau'=>$done, 'tersisa'=>$needed->count()-$done,
                'salah'=>$needed->where('kind','salah')->count(), 'kosong'=>$needed->where('kind','kosong')->count(),
                'benar'=>$cards->where('kind','benar')->count(), 'unavailable'=>$cards->where('kind','unavailable')->count(), 'semua'=>$cards->count(),
            ]];
    }

    public function setReviewed(TryoutAttempt|ClassPracticeAttempt $attempt, int $itemId, int $userId, ?int $classId, bool $mark): bool
    {
        $this->authorize($attempt, $userId, $classId);
        return DB::transaction(function () use ($attempt, $itemId, $userId, $classId, $mark) {
            // Same class-before-attempt lock order as the existing attempt engine.
            if ($classId !== null) app(MemberEntitlementService::class)->assertClassAccess($classId, $userId, true);
            $locked = $attempt->newQuery()->whereKey($attempt->id)->lockForUpdate()->firstOrFail();
            $this->authorize($locked, $userId, $classId);
            $cat = $locked instanceof TryoutAttempt;
            $item = ($cat ? $locked->package : $locked->practice)->items()->whereKey($itemId)->with('version.options')->firstOrFail();
            $answer = $locked->answers()->where($cat ? 'tryout_package_item_id' : 'class_practice_item_id', $itemId)->first();
            abort_unless(in_array($this->kind($item, $answer), ['salah','kosong'], true), 422);
            $current = $this->states($locked, $userId, true)[$itemId.':'.$item->question_version_id] ?? false;
            if ($current === $mark) return false;
            AuditLog::query()->create(['actor_id'=>$userId, 'action'=>$mark ? self::MARK : self::UNMARK,
                'subject_type'=>$locked::class, 'subject_id'=>$locked->id, 'before_summary'=>['reviewed'=>$current],
                'after_summary'=>['reviewed'=>$mark, 'item_id'=>$itemId, 'version_id'=>(int)$item->question_version_id], 'created_at'=>now('UTC')]);
            return true;
        }, 3);
    }
}
