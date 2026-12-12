<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Question;
use App\Models\QuickQuiz;
use App\Models\QuickQuizAttempt;
use App\Models\QuickQuizAttemptAnswer;
use App\Models\QuickQuizVersionItem;
use App\Models\Topic;
use App\Models\User;
use Database\Seeders\SiapegawaiSubjectsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class SiapegawaiQuickQuizMemberReviewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SiapegawaiSubjectsSeeder::class);
    }

    private function member(string $role = 'participant', string $status = 'active'): User
    {
        return User::factory()->create(['role' => $role, 'status' => $status]);
    }

    /** A single pinned quiz version, no quota/start/score engine involved in fixture creation. */
    private function fixture(User $owner, string $status = 'completed'): array
    {
        $quiz = QuickQuiz::query()->create(['code' => 'QQ-F2-'.substr(bin2hex(random_bytes(6)), 0, 9), 'status' => 'draft']);
        $version = $quiz->versions()->create([
            'version_number' => 1, 'status' => 'published', 'title' => 'Ulasan Pinned F2',
            'seconds_per_question' => 90, 'published_at' => now(),
        ]);
        $topic = Topic::query()->firstOrFail();
        $items = [];
        foreach (range(1, 4) as $i) {
            $question = Question::query()->create([
                'topic_id' => $topic->id, 'code' => 'F2-Q-'.bin2hex(random_bytes(5)), 'status' => 'published',
            ]);
            $qv = $question->versions()->create([
                'version_number' => 1, 'body' => 'Naskah F2 '.$i,
                'explanation' => 'Pembahasan pinned F2 '.$i,
                'review_status' => 'published', 'published_at' => now(),
            ]);
            $qv->options()->createMany([
                ['label' => 'A', 'body' => 'Opsi benar '.$i, 'sort_order' => 1, 'is_correct' => true],
                ['label' => 'B', 'body' => 'Opsi salah '.$i, 'sort_order' => 2, 'is_correct' => false],
            ]);
            $question->update(['current_version_id' => $qv->id]);
            $items[] = $version->items()->create([
                'question_version_id' => $qv->id, 'sort_order' => $i,
                'subject_code_snapshot' => 'TIU', 'subject_name_snapshot' => 'Bidang pinned',
                'topic_name_snapshot' => $i <= 2 ? 'Topik A pinned' : 'Topik B pinned',
            ]);
        }
        $quiz->update(['status' => 'published', 'current_version_id' => $version->id]);
        $attempt = QuickQuizAttempt::query()->create([
            'user_id' => $owner->id, 'quick_quiz_version_id' => $version->id,
            'start_key' => 'f2-'.bin2hex(random_bytes(12)),
            'status' => $status, 'phase' => $status === 'active' ? 'feedback' : 'finished',
            'current_index' => 1, 'total_questions' => 4,
            'question_started_at' => now()->subMinutes(4),
            'question_expires_at' => now()->subMinutes(3), 'last_seen_at' => now(),
            'started_at' => now()->subMinutes(4),
            'finished_at' => $status === 'active' ? null : now(),
            'correct_count' => 1, 'score_percent' => $status === 'active' ? null : 25,
        ]);
        $answers = [];
        foreach ($items as $index => $item) {
            // Abandoned/active sessions only locked the first two issued items.
            if ($status !== 'completed' && $index >= 2) break;
            $timeout = $index === 1;
            $correct = $index === 2;
            $answers[] = QuickQuizAttemptAnswer::query()->create([
                'quick_quiz_attempt_id' => $attempt->id,
                'quick_quiz_version_item_id' => $item->id,
                'status' => $timeout ? 'timeout' : 'answered',
                'answer_label' => $timeout ? null : ($correct ? 'A' : 'B'),
                'is_correct' => $correct,
                'response_ms' => 800, 'locked_at' => now(),
            ]);
        }
        return [$attempt, $answers, $items, $topic];
    }

    public function test_finished_attempt_filters_only_locked_wrong_and_timeouts_without_database_write(): void
    {
        $user = $this->member();
        [$attempt] = $this->fixture($user);
        $before = [
            DB::table('audit_logs')->count(),
            DB::table('quick_quiz_attempt_answers')->count(),
            $attempt->fresh()->updated_at?->toDateTimeString(),
        ];
        $response = $this->actingAs($user)->get(route('member.quick-quizzes.review', $attempt));
        $response->assertOk()->assertSee('Fokus ulasan')->assertSee('0 / 3')
            ->assertSee('Naskah F2 1')->assertSee('Naskah F2 2')
            ->assertDontSee('Naskah F2 3')->assertSee('Naskah F2 4')
            ->assertHeader('Cache-Control');
        // Cache-Control directives are unordered; Symfony may canonicalize their order.
        // Require BOTH privacy directives rather than a brittle byte-for-byte string.
        $cacheDirectives = array_map('trim', explode(',', strtolower((string) $response->headers->get('Cache-Control'))));
        $this->assertContains('private', $cacheDirectives);
        $this->assertContains('no-store', $cacheDirectives);
        $this->assertNotContains('public', $cacheDirectives);
        $this->get(route('member.quick-quizzes.review', ['attempt' => $attempt, 'filter' => 'salah']))
            ->assertOk()->assertSee('Naskah F2 1')->assertDontSee('Naskah F2 2');
        $this->get(route('member.quick-quizzes.review', ['attempt' => $attempt, 'filter' => 'waktu_habis']))
            ->assertOk()->assertSee('Waktu habis / tidak terjawab')
            ->assertSee('Naskah F2 2')->assertDontSee('Naskah F2 1');
        $this->get(route('member.quick-quizzes.review', ['attempt' => $attempt, 'filter' => 'semua']))
            ->assertOk()->assertSee('Naskah F2 3');
        $this->assertSame($before[0], DB::table('audit_logs')->count());
        $this->assertSame($before[1], DB::table('quick_quiz_attempt_answers')->count());
        $this->assertSame($before[2], $attempt->fresh()->updated_at?->toDateTimeString());
    }

    public function test_mark_unmark_persists_reload_is_idempotent_and_preserves_score(): void
    {
        $user = $this->member();
        [$attempt, $answers] = $this->fixture($user);
        $original = $attempt->only(['status', 'phase', 'score_percent', 'correct_count', 'current_index']);
        $url = route('member.quick-quizzes.review.mark', ['attempt' => $attempt, 'answer' => $answers[0]]);
        $this->actingAs($user)->post($url)->assertRedirect();
        $this->post($url)->assertRedirect();
        $this->assertDatabaseCount('audit_logs', 1);
        $this->get(route('member.quick-quizzes.review', $attempt))->assertOk()
            ->assertSee('Sudah Anda baca')->assertSee('1 / 3');
        $this->post(route('member.quick-quizzes.review.unmark', ['attempt' => $attempt, 'answer' => $answers[0]]))
            ->assertRedirect();
        $this->assertDatabaseCount('audit_logs', 2);
        $this->get(route('member.quick-quizzes.review', $attempt))->assertSee('0 / 3');
        $this->assertEquals($original, $attempt->fresh()->only(array_keys($original)));
        $this->assertDatabaseCount('quick_quiz_attempt_answers', 4);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $user->id, 'subject_id' => $answers[0]->id,
            'action' => 'member.qq_review.unmark',
        ]);
        $payload = AuditLog::query()->latest('id')->firstOrFail()->after_summary;
        $this->assertArrayNotHasKey('body', $payload);
        $this->assertArrayNotHasKey('answer_label', $payload);
    }

    public function test_other_accounts_active_attempts_and_correct_answers_cannot_be_marked(): void
    {
        $owner = $this->member();
        [$attempt, $answers] = $this->fixture($owner);
        $foreign = $this->member();
        $url = route('member.quick-quizzes.review.mark', ['attempt' => $attempt, 'answer' => $answers[0]]);
        $this->actingAs($foreign)->get(route('member.quick-quizzes.review', $attempt))->assertForbidden();
        $this->post($url)->assertForbidden();
        $this->actingAs($owner)->post(route('member.quick-quizzes.review.mark', [
            'attempt' => $attempt, 'answer' => $answers[2],
        ]))->assertUnprocessable();
        [$active, $locked] = $this->fixture($owner, 'active');
        $this->get(route('member.quick-quizzes.review', $active))->assertNotFound();
        $this->post(route('member.quick-quizzes.review.mark', [
            'attempt' => $active, 'answer' => $locked[0],
        ]))->assertNotFound();
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_abandoned_does_not_disclose_unissued_questions_or_answers(): void
    {
        $user = $this->member();
        [$attempt] = $this->fixture($user, 'abandoned');
        $this->actingAs($user)->get(route('member.quick-quizzes.review', ['attempt' => $attempt, 'filter' => 'semua']))
            ->assertOk()->assertSee('Naskah F2 1')->assertSee('Naskah F2 2')
            ->assertDontSee('Naskah F2 3')->assertDontSee('Pembahasan pinned F2 4');
    }

    public function test_snapshot_topic_and_pinned_question_version_survive_master_changes(): void
    {
        $user = $this->member();
        [$attempt, , $items, $topic] = $this->fixture($user);
        $topic->update(['name' => 'MASTER DIGANTI']);
        $original = $items[0]->version;
        $original->question->versions()->create([
            'version_number' => 2, 'body' => 'Naskah TERBARU yang tidak dipin',
            'explanation' => 'Pembahasan TERBARU', 'review_status' => 'draft',
        ]);
        $this->actingAs($user)->get(route('member.quick-quizzes.review', $attempt))
            ->assertOk()->assertSee('Topik A pinned')->assertSee('Naskah F2 1')
            ->assertDontSee('MASTER DIGANTI')->assertDontSee('Naskah TERBARU');
    }

    public function test_entry_points_provide_review_link_and_invalid_filter_defaults_safely(): void
    {
        $user = $this->member();
        [$attempt] = $this->fixture($user);
        $this->actingAs($user)->get(route('member.quick-quizzes.history'))
            ->assertOk()->assertSee('Hasil &amp; ulasan', false)->assertDontSee('Lihat review');
        $this->get(route('member.quick-quizzes.result', $attempt))
            ->assertOk()->assertSee('Fokus ulasan');
        $this->get(route('member.quick-quizzes.review', ['attempt' => $attempt, 'filter' => 'evil']))
            ->assertOk()->assertSee('Naskah F2 1')->assertDontSee('Naskah F2 3');
    }

    public function test_unified_result_and_async_fragment_preserve_locked_answer_contract(): void
    {
        $user = $this->member();
        [$attempt, $answers] = $this->fixture($user);
        $result = route('member.quick-quizzes.result', $attempt);
        $review = route('member.quick-quizzes.review', ['attempt' => $attempt, 'filter' => 'salah']);
        $this->actingAs($user)->get($result)->assertOk()->assertSee('Hasil &amp; ulasan', false)
            ->assertSee('Naskah F2 3')->assertSee('qq-answer-choice--correct')->assertSee('qq-answer-choice--incorrect');
        $this->get($result, ['X-QQ-Review' => 'fragment'])->assertOk()
            ->assertSee('id="qq-review-content"', false)->assertDontSee('<html', false)->assertSee('Naskah F2 3');
        $fragment = $this->get($review, ['X-QQ-Review' => 'fragment']);
        $fragment->assertOk()->assertSee('id="qq-review-content"', false)->assertDontSee('<html', false)
            ->assertSee('Naskah F2 1')->assertDontSee('Naskah F2 2')->assertDontSee('Naskah F2 3');
        $this->assertStringContainsString('no-store', $fragment->headers->get('Cache-Control'));
        $this->post(route('member.quick-quizzes.review.mark', ['attempt' => $attempt, 'answer' => $answers[0]]), ['filter' => 'salah'], ['X-QQ-Review' => 'fragment'])->assertRedirect();
        $this->get($review, ['X-QQ-Review' => 'fragment'])->assertSee('1 / 3')->assertSee('Sudah Anda baca');
        $this->actingAs($this->member())->get($review, ['X-QQ-Review' => 'fragment'])->assertForbidden();
    }

    public function test_roles_and_suspended_accounts_cannot_access_review(): void
    {
        $owner = $this->member();
        [$attempt] = $this->fixture($owner);
        $this->actingAs($this->member('operational_admin'))
            ->get(route('member.quick-quizzes.review', $attempt))->assertForbidden();
        $this->actingAs($this->member('participant', 'suspended'))
            ->get(route('member.quick-quizzes.review', $attempt))->assertForbidden();
    }
}
