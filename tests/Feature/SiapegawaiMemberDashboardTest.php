<?php

namespace Tests\Feature;

use App\Models\{AccessGrant, ClassEnrollment, QuickQuizDailyQuotaCounter, User};
use App\Services\{MemberDashboardService, MemberEntitlementService, MemberTryoutService, PackageUpgradeService, QuickQuizReviewService, QuickQuizQuotaService};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Fixtures\{MemberDashboardFixture as Fixture, MemberEntitlementFixture};
use Tests\TestCase;

final class SiapegawaiMemberDashboardTest extends TestCase
{
    use RefreshDatabase;
    private array $f;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['entitlement.qa_mode'=>true]);
        $this->f = MemberEntitlementFixture::build();
    }

    private function data(User $user): array
    {
        return app(MemberDashboardService::class)->forUser($user, app(MemberEntitlementService::class)->scope($user));
    }

    public function test_new_participant_empty_and_owner_isolation(): void
    {
        $other = Fixture::participant();
        [$attempt] = Fixture::finished($other, $this->f['qq'][0]);
        Fixture::active($other, $this->f['qq'][5], $this->f['cat'][3]);
        $user = $this->f['user'];
        $response = $this->actingAs($user)->get(route('dashboard'))->assertOk()
            ->assertSee('Belum ada aktivitas selesai')->assertSee('Pilih Quiz Kilat')->assertSee('Akses Dasar');
        $response->assertDontSee(route('member.quick-quizzes.review',$attempt), false);
        $data = $response->viewData('learning');
        $this->assertSame(['qq'=>0,'cat'=>0,'class'=>0], $data['stats']);
        $this->assertSame([], $data['actions']);
        $this->assertNull($data['review']);
        $this->assertSame([], $data['recent']);
    }

    public function test_active_deadlines_and_dashboard_is_read_only(): void
    {
        $user = $this->f['user'];
        [$qq,$cat] = Fixture::active($user,$this->f['qq'][5],$this->f['cat'][3]);
        $qq->update(['question_started_at'=>now()->subMinutes(2),'question_expires_at'=>now()->subMinute()]);
        $snapshot = fn () => collect(['quick_quiz_attempts','quick_quiz_attempt_answers','tryout_attempts','tryout_attempt_answers','qq_quota_usages','qq_daily_quota_counters','learning_material_progress','access_grants','audit_logs'])
            ->mapWithKeys(fn ($table) => [$table=>DB::table($table)->orderBy('id')->get()->toJson()])->all();
        $before = $snapshot();
        $response = $this->actingAs($user)->get(route('dashboard'))->assertOk()
            ->assertSee(route('member.quick-quizzes.take',$qq),false)->assertSee(route('member.tryouts.take',$cat),false);
        $this->assertSame(['cat','qq'],array_column($response->viewData('learning')['actions'],'kind'));
        $this->assertSame($before,$snapshot());
        $qq->update(['last_seen_at'=>now()->subMinutes(31)]);
        $cat->update(['expires_at'=>now()->subSecond()]);
        $before = $snapshot();
        $response = $this->get(route('dashboard'))->assertOk()->assertSee('Periksa sesi QQ')->assertSee('Periksa hasil CAT');
        $this->assertSame([], $response->viewData('learning')['actions']);
        $this->assertSame($before,$snapshot());
    }

    public function test_latest_review_matches_f2_marks_and_recent_history(): void
    {
        $user = $this->f['user'];
        [$attempt,$answers] = Fixture::finished($user,$this->f['qq'][0]);
        $cat = app(MemberTryoutService::class)->start($user,$this->f['cat'][3]);
        app(MemberTryoutService::class)->submit($cat);
        $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertSee('1 / 2')->assertSee('1 tersisa')
            ->assertSee(route('member.quick-quizzes.review',['attempt'=>$attempt,'filter'=>'perlu']),false);
        $first = $this->data($user);
        $this->assertSame(['qq'=>1,'cat'=>1,'class'=>0],$first['stats']);
        $this->assertCount(2,$first['recent']);
        app(QuickQuizReviewService::class)->setReviewed($attempt,$answers[1],(int)$user->id,true);
        $this->get(route('dashboard'))->assertOk()->assertSee('2 / 2')->assertSee('0 tersisa');
        app(QuickQuizReviewService::class)->setReviewed($attempt,$answers[0],(int)$user->id,false);
        $this->assertSame(1,$this->data($user)['review']['counts']['tersisa']);
        $attempt->update(['finished_at'=>now()->subDays(8)]);
        $this->assertSame(0,$this->data($user)['stats']['qq']);
    }

    public function test_class_next_material_respects_revocation_and_draft(): void
    {
        $user = $this->f['user']; $class = $this->f['generalClass'];
        $materials = Fixture::classProgress($user,$class);
        $response = $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertSee('Materi F4 2')
            ->assertSee(route('member.classes.show',$class).'#materi-'.$materials[1]->id,false);
        $this->assertSame(1,$response->viewData('learning')['stats']['class']);
        $materials[1]->update(['status'=>'draft']);
        $this->assertSame([], $this->data($user)['actions']);
        $materials[1]->update(['status'=>'published']);
        ClassEnrollment::query()->create(['class_id'=>$class->id,'user_id'=>$user->id,'status'=>'revoked']);
        $response = $this->get(route('dashboard'))->assertOk()->assertDontSee('Materi F4 2')->assertDontSee('Materi F4 1');
        $this->assertSame(0,$response->viewData('learning')['stats']['class']);
    }

    public function test_pending_quota_and_expiry_use_server_state(): void
    {
        $user = $this->f['user']; $up = app(PackageUpgradeService::class);
        $request = $up->request($user,$this->f['focus']);
        $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertSee('Menunggu verifikasi')->assertSee($request->reference);
        $up->decide($this->f['admin'],$request,'completed','Simulasi QA tanpa pembayaran.',true,'QRIS QA');
        $this->get(route('dashboard'))->assertOk()->assertSee('Paket Fokus')->assertSee('Berlaku hingga')->assertDontSee('data-dashboard-pending',false);
        Fixture::classProgress($user,$this->f['specialClass']);
        $this->assertSame('class',$this->data($user)['actions'][0]['kind']);
        AccessGrant::query()->where('user_id',$user->id)->update(['ends_at'=>now()->subSecond()]);
        $quota = app(QuickQuizQuotaService::class)->remaining($user);
        QuickQuizDailyQuotaCounter::query()->create(['user_id'=>$user->id,'bucket_date_wib'=>$quota['bucket_date_wib'],'consumed_count'=>$quota['daily_limit']]);
        $response = $this->get(route('dashboard'))->assertOk()->assertSee('Akses Dasar')->assertSee('Kuota habis')->assertDontSee('Materi F4 2');
        $this->assertFalse($response->viewData('learning')['canStartQq']);
        $this->assertSame([], $response->viewData('learning')['actions']);
    }

    public function test_pilot_branch_and_bounded_queries(): void
    {
        $user = $this->f['user'];
        for ($i=0;$i<8;$i++) Fixture::finished($user,$this->f['qq'][0]);
        DB::enableQueryLog(); DB::flushQueryLog();
        try {
            $data = $this->data($user);
            $this->assertLessThanOrEqual(55,count(DB::getQueryLog()));
            $this->assertCount(5,$data['recent']);
            $this->assertSame(8,$data['stats']['qq']);
        } finally { DB::disableQueryLog(); DB::flushQueryLog(); }
        // The controller must short-circuit the general dashboard in pilot mode, before F3 entitlement is resolved.
        config(['pilot.mode'=>true]);
        $request = \Illuminate\Http\Request::create('/dashboard');
        $request->setUserResolver(fn () => $user);
        $view = app(\App\Http\Controllers\DashboardController::class)->participant($request);
        $this->assertSame('pilot.dashboard',$view->name());
    }
}
