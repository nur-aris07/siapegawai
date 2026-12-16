<?php

namespace Tests\Feature;

use App\Models\{AccessGrant, MemberPlan, PackageUpgradeRequest, QuickQuizAttempt, QuickQuizDailyQuotaCounter, TryoutAttempt, User};
use App\Services\{MemberEntitlementService, MemberPlanService, MemberTryoutService, PackageCatalogService, PackageUpgradeService, QuickQuizAttemptService, QuickQuizQuotaService};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Fixtures\MemberEntitlementFixture;
use Tests\TestCase;

class SiapegawaiMemberEntitlementTest extends TestCase
{
    use RefreshDatabase;

    private array $f;
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        config(['entitlement.qa_mode'=>true]);
        $this->f=MemberEntitlementFixture::build();
    }

    private function grant(): AccessGrant
    {
        $service=app(PackageUpgradeService::class);
        $r=$service->request($this->f['user'],$this->f['focus']);
        $service->decide($this->f['admin'],$r,'completed','Simulasi QA tanpa pembayaran.',true,'Transfer bank (QA)');
        return AccessGrant::query()->where('user_id',$this->f['user']->id)->latest('id')->firstOrFail();
    }

    public function test_basic_allowlist_is_enforced_at_catalog_and_direct_start(): void
    {
        $this->actingAs($this->f['user']);
        $this->get(route('member.quick-quizzes.index'))->assertOk()->assertSee('Akses terkunci');
        $this->get(route('member.quick-quizzes.show',$this->f['qq'][0]))->assertOk();
        $this->get(route('member.quick-quizzes.show',$this->f['qq'][1]))->assertForbidden();
        $this->post(route('member.quick-quizzes.start',$this->f['qq'][1]),['start_key'=>'blocked-key-f3-00001'])->assertForbidden();
        $this->post(route('member.tryouts.start',$this->f['cat'][0]))->assertForbidden();
        $this->assertDatabaseCount('quick_quiz_attempts',0);
        $this->assertDatabaseCount('tryout_attempts',0);
        $this->assertDatabaseCount('qq_quota_usages',0);
        $this->post(route('member.quick-quizzes.start',$this->f['qq'][0]),['start_key'=>'allowed-key-f3-00001'])->assertRedirect();
        $this->assertDatabaseCount('quick_quiz_attempts',1);
    }

    public function test_admin_editor_and_quote_are_version_bound_and_no_sales(): void
    {
        $focus=$this->f['focus'];$admin=$this->f['admin'];$user=$this->f['user'];
        $this->actingAs($user)->get(route('page.paket'))->assertOk()->assertSee('Rp19.000')->assertSee('Buat quote QA');
        $this->post(route('member.packages.request.store',$focus),['confirmed'=>1])->assertRedirect();
        $r=PackageUpgradeRequest::query()->firstOrFail();
        $this->assertSame(19000,$r->quote_terms['price_idr']);
        $this->assertNull(app(PackageUpgradeService::class)->whatsappUrl($r));
        $this->assertSame($r->id,app(PackageUpgradeService::class)->request($user,$focus)->id);
        $this->assertDatabaseCount('access_grants',0);
        $old=$focus->published_version_id;
        $catalog=app(PackageCatalogService::class);
        $catalog->startRevision($admin,$focus);
        $draft=$focus->versions()->where('status','draft')->firstOrFail();
        $this->actingAs($admin)->get(route('admin.packages.show',$focus))->assertOk()->assertSee('Hak akses paket');
        $this->put(route('admin.packages.draft.update',$focus),['title'=>'Paket Fokus','summary'=>'Versi QA baru','benefits'=>'','fingerprint'=>$catalog->fingerprint($draft)]+array_replace($draft->entitlement_terms,['price_idr'=>25000,'duration_days'=>60,'qq_ids'=>[$this->f['qq'][0]->id,$this->f['qq'][1]->id,$this->f['qq'][2]->id,$this->f['qq'][4]->id]]))->assertRedirect()->assertSessionHasNoErrors();
        $catalog->publish($admin,$focus,$catalog->fingerprint($draft->fresh()));
        $this->assertNotSame($old,$focus->fresh()->published_version_id);
        $this->assertSame(19000,$r->fresh()->quote_terms['price_idr']);
        $this->assertNull($r->fresh()->payment_confirmation);
        $this->get(route('admin.packages.requests',['request'=>$r->id]))->assertOk()->assertSee('Paket belum aktif')->assertDontSee('Masa akses awal berakhir');
        $this->actingAs($user)->get(route('member.packages.request',$r))->assertOk()->assertSee('Batas konfirmasi quote')->assertDontSee('Masa akses awal berakhir');
        $this->get(route('page.paket'))->assertOk()->assertSee('Pengajuan paket sedang diproses')->assertSee('Lihat rincian pengajuan')->assertDontSee('Buat quote QA');
        $this->actingAs($admin);
        $this->travel(2)->hours();
        $approvedAt=now()->startOfSecond();
        $this->travelTo($approvedAt);
        $this->post(route('admin.packages.requests.decide',$r),['decision'=>'completed','reason'=>'Simulasi QA tanpa pembayaran','confirmed'=>1,'manual_verified'=>1,'payment_method'=>'Transfer bank (QA)'])->assertRedirect()->assertSessionHasNoErrors();
        $grant=AccessGrant::query()->firstOrFail();
        $this->assertEquals($old,$grant->entitlement_version_id);
        $this->assertEquals(30,$grant->starts_at->diffInDays($grant->ends_at));
        $this->assertTrue($grant->starts_at->equalTo($approvedAt));
        $this->assertTrue($grant->ends_at->equalTo($approvedAt->copy()->addDays(30)));
        $this->assertTrue($grant->starts_at->gt($r->created_at));
        $this->assertTrue($r->fresh()->processed_at->equalTo($grant->starts_at));
        $this->assertSame($grant->starts_at->toIso8601String(),$r->fresh()->payment_confirmation['access_starts_at']);
        $this->assertSame($grant->ends_at->toIso8601String(),$r->fresh()->payment_confirmation['access_ends_at']);
        $this->get(route('admin.packages.requests',['request'=>$r->id]))->assertOk()->assertSee('Paket mulai aktif')->assertSee('Masa akses awal berakhir')->assertDontSee('Batas konfirmasi quote');
        $this->actingAs($user)->get(route('member.packages.request',$r))->assertOk()->assertSee('Paket mulai aktif')->assertSee('Masa akses awal berakhir')->assertDontSee('Batas konfirmasi quote');
        $this->actingAs($admin);
        $scope=app(MemberEntitlementService::class)->scope($user);
        $this->assertContains($this->f['qq'][3]->id,$scope['qq_ids']);
        $this->assertNotContains($this->f['qq'][4]->id,$scope['qq_ids']);
        $this->assertDatabaseCount('access_grants',1);
        $this->post(route('admin.packages.requests.decide',$r),['decision'=>'completed','reason'=>'Simulasi QA tanpa pembayaran','confirmed'=>1,'manual_verified'=>1,'payment_method'=>'Transfer bank (QA)'])->assertSessionHasErrors('request');
        $this->assertDatabaseCount('access_grants',1);
        $this->travelBack();
    }

    public function test_focus_expiry_preserves_active_attempt_history_and_quota(): void
    {
        $user=$this->f['user'];$grant=$this->grant();
        $this->actingAs($user)->get(route('member.quick-quizzes.show',$this->f['qq'][1]))->assertOk();
        $this->get(route('member.quick-quizzes.show',$this->f['qq'][4]))->assertForbidden();
        $this->post(route('member.tryouts.start',$this->f['cat'][2]))->assertForbidden();
        $qq=app(QuickQuizAttemptService::class)->start($user,$this->f['qq'][1],'f3-premium-00000001');
        $cat=app(MemberTryoutService::class)->start($user,$this->f['cat'][0]);
        $this->assertSame(1,app(QuickQuizQuotaService::class)->remaining($user)['consumed']);
        $grant->update(['ends_at'=>now()]);
        $this->assertSame('PEJUANG',app(MemberPlanService::class)->current($user)['plan']->code);
        $this->get(route('member.quick-quizzes.take',$qq))->assertOk();
        $this->get(route('member.tryouts.take',$cat))->assertOk();
        app(MemberTryoutService::class)->submit($cat);
        $this->get(route('member.tryouts.result',$cat))->assertOk();
        $this->post(route('member.tryouts.start',$this->f['cat'][1]))->assertForbidden();
        $this->assertSame(1,app(QuickQuizQuotaService::class)->remaining($user)['consumed']);
        $this->grant();
        $this->assertSame(1,app(QuickQuizQuotaService::class)->remaining($user)['consumed']);
        $this->assertDatabaseCount('access_grants',2);
        $this->assertDatabaseCount('tryout_attempts',1);
        $this->assertDatabaseCount('quick_quiz_attempts',1);
    }

    public function test_quote_expiry_and_insufficient_supply_fail_closed(): void
    {
        $service=app(PackageUpgradeService::class);$focus=$this->f['focus'];
        $r=$service->request($this->f['user'],$focus);$r->update(['quote_expires_at'=>now()->subMinute()]);
        $this->actingAs($this->f['admin'])->post(route('admin.packages.requests.decide',$r),['decision'=>'completed','reason'=>'Simulasi QA tanpa pembayaran','confirmed'=>1,'manual_verified'=>1,'payment_method'=>'Transfer bank (QA)'])->assertSessionHasErrors('entitlement_terms');
        $this->assertDatabaseCount('access_grants',0);
        $this->assertSame('pending',$r->fresh()->status);
        $service->decide($this->f['admin'],$r,'rejected','Quote QA kedaluwarsa.',false);
        $this->assertDatabaseCount('access_grants',0);
        $this->assertNull($r->fresh()->payment_confirmation);
        $this->get(route('admin.packages.requests',['request'=>$r->id]))->assertOk()->assertSee('Paket tidak diaktifkan')->assertDontSee('Masa akses awal berakhir')->assertDontSee('Batas konfirmasi quote');
        $this->actingAs($this->f['user'])->get(route('member.packages.request',$r))->assertOk()->assertSee('Paket tidak diaktifkan')->assertDontSee('Masa akses awal berakhir');
        $fresh=$service->request($this->f['user'],$focus);
        $this->assertNotSame($r->id,$fresh->id);
        $this->assertTrue($fresh->quote_expires_at->isFuture());
        $this->f['cat'][1]->update(['status'=>'archived']);
        $this->expectException(ValidationException::class);
        app(MemberEntitlementService::class)->quote($focus);
    }

    public function test_legacy_grants_remain_legacy_and_f3_off_cannot_activate(): void
    {
        $u=User::factory()->create(['role'=>'participant','status'=>'active']);
        $plan=MemberPlan::query()->where('code','ABDI_NEGARA')->firstOrFail();
        app(MemberPlanService::class)->setPlan($this->f['admin'],$u,$plan,'Legacy grant QA.');
        $this->assertNull(app(MemberEntitlementService::class)->scope($u));
        $r=app(PackageUpgradeService::class)->request($this->f['user'],$this->f['focus']);
        config(['entitlement.qa_mode'=>false]);
        $this->actingAs($this->f['user'])->post(route('member.packages.request.store',$this->f['focus']),['confirmed'=>1])->assertForbidden();
        $this->actingAs($this->f['admin'])->post(route('admin.packages.requests.decide',$r),['decision'=>'completed','reason'=>'Simulasi QA tanpa pembayaran','confirmed'=>1,'manual_verified'=>1,'payment_method'=>'Transfer bank (QA)'])->assertForbidden();
        $this->assertDatabaseCount('access_grants',1);
        $this->assertNull(app(MemberEntitlementService::class)->scope($this->f['user']));
    }

    public function test_general_content_available_without_package_and_special_class_access_is_guarded(): void
    {
        $user=$this->f['user'];$general=$this->f['generalClass'];$special=$this->f['specialClass'];$manual=$this->f['manualClass'];
        $service=app(MemberEntitlementService::class);$scope=$service->scope($user);
        $this->assertNotContains($this->f['qq'][5]->id,$scope['qq_ids']);
        $this->assertNotContains($this->f['cat'][3]->id,$scope['cat_ids']);
        $this->actingAs($user)->get(route('member.quick-quizzes.show',$this->f['qq'][5]))->assertOk();
        $this->post(route('member.quick-quizzes.start',$this->f['qq'][5]),['start_key'=>'general-f3-00000001'])->assertRedirect();
        $this->assertSame(1,app(QuickQuizQuotaService::class)->remaining($user)['consumed']);
        $this->post(route('member.tryouts.start',$this->f['cat'][3]))->assertRedirect();
        $this->get(route('member.classes.index'))->assertOk()->assertSee($general->title)->assertSee($special->title);
        $this->get(route('member.classes.show',$general))->assertOk();
        $this->get(route('member.classes.show',$special))->assertNotFound();
        $this->get(route('member.classes.show',$manual))->assertNotFound();
        $this->get(route('member.class-practices.index',$special))->assertNotFound();
        $this->assertDatabaseCount('enrollments',0);
        $grant=$this->grant();
        $this->get(route('member.classes.show',$special))->assertOk();
        $this->get(route('member.class-practices.index',$special))->assertOk();
        $this->get(route('member.classes.show',$manual))->assertNotFound();
        $grant->update(['ends_at'=>now()]);
        $this->get(route('member.classes.show',$special))->assertNotFound();
        $this->get(route('member.classes.show',$general))->assertOk();
        \App\Models\ClassEnrollment::query()->create(['class_id'=>$general->id,'user_id'=>$user->id,'status'=>'revoked']);
        $this->get(route('member.classes.show',$general))->assertNotFound();
        $this->get(route('member.class-practices.index',$general))->assertNotFound();
    }

    public function test_request_history_is_owned_and_admin_queue_is_paginated(): void
    {
        $user=$this->f['user'];$admin=$this->f['admin'];$service=app(PackageUpgradeService::class);
        $request=$service->request($user,$this->f['focus']);
        $other=User::factory()->create(['role'=>'participant','status'=>'active']);
        $otherRequest=$service->request($other,$this->f['focus']);
        $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertSee('Menunggu verifikasi');
        $this->get(route('member.packages.requests.index'))->assertOk()->assertSee($request->reference)->assertDontSee($otherRequest->reference);
        $this->get(route('member.packages.request',$otherRequest))->assertNotFound();
        $this->get(route('admin.packages.requests'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.packages.requests',['request'=>$request->id]))->assertOk()->assertSee($request->reference)->assertSee('Proses keputusan')->assertDontSee('data-pkg-request-table',false);
        $this->get(route('admin.packages.requests'))->assertOk()->assertSee('data-pkg-request-table',false)->assertDontSee('Proses keputusan');
        $this->get(route('admin.packages.requests',['status'=>'pending','q'=>$request->reference,'draw'=>1,'length'=>15,'start'=>0]),['X-Requested-With'=>'XMLHttpRequest','Accept'=>'application/json'])
            ->assertOk()->assertJsonPath('recordsFiltered',1)->assertJsonPath('data.0.reference',$request->reference);
        $this->actingAs($user)->post(route('admin.packages.content-access.save'),['kind'=>'qq','id'=>$this->f['qq'][0]->id,'access'=>'general','expected_access'=>'package','confirmed'=>1])->assertForbidden();
        $this->actingAs($admin)->post(route('admin.packages.content-access.save'),['kind'=>'qq','id'=>$this->f['qq'][0]->id,'access'=>'general','expected_access'=>'package','confirmed'=>1])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('general',$this->f['qq'][0]->fresh()->entitlement_access);
        $this->post(route('admin.packages.content-access.save'),['kind'=>'class','id'=>$this->f['manualClass']->id,'access'=>'general','expected_access'=>'enrollment','confirmed'=>1])->assertSessionHasErrors('access');
        $this->assertSame('enrollment',$this->f['manualClass']->fresh()->entitlement_access);
    }

    public function test_creation_classification_defaults_and_navigation(): void
    {
        $admin=$this->f['admin'];
        $this->actingAs($admin)->get(route('admin.quick-quizzes.create'))->assertOk()->assertSee('Umum (default)');
        $this->post(route('admin.quick-quizzes.store'),['code'=>'F3-NEW-QQ','title'=>'Quiz umum baru','seconds_per_question'=>30])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('quick_quizzes',['code'=>'F3-NEW-QQ','entitlement_access'=>'general','status'=>'draft']);
        $this->post(route('admin.quick-quizzes.store'),['code'=>'F3-NEW-SPECIAL','title'=>'Quiz khusus baru','seconds_per_question'=>30,'entitlement_access'=>'package'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('quick_quizzes',['code'=>'F3-NEW-SPECIAL','entitlement_access'=>'package']);
        $this->post(route('tryouts.admin.store'),['code'=>'F3-NEW-CAT','name'=>'Tryout khusus baru','duration_minutes'=>30,'max_attempts'=>2,'entitlement_access'=>'package'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('tryout_packages',['code'=>'F3-NEW-CAT','entitlement_access'=>'package']);
        $class=['title'=>'Kelas umum baru','description'=>'Deskripsi kelas sintetis baru untuk QA.'];
        $this->post(route('admin.classes.store'),$class)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('classes',['title'=>'Kelas umum baru','entitlement_access'=>'general','status'=>'draft']);
        $this->post(route('admin.classes.store'),array_replace($class,['title'=>'Kelas kapasitas QA','capacity'=>5]))->assertSessionHasErrors('capacity');
        $this->post(route('admin.classes.store'),array_replace($class,['title'=>'Kelas enrollment QA','capacity'=>5,'entitlement_access'=>'enrollment']))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('classes',['title'=>'Kelas enrollment QA','entitlement_access'=>'enrollment','capacity'=>5]);
        $this->get(route('admin.learning.content-access'))->assertOk()->assertSee('Klasifikasi Konten')->assertDontSee('Kembali ke katalog')->assertDontSee('name="confirmed"',false)->assertSee('id="classification-dialog"',false)->assertSee('data-sg-classification-link',false);
        $this->get(route('admin.learning.content-access',['kind'=>'qq','q'=>'F3-NEW-SPECIAL','access'=>'package','status'=>'draft','draw'=>1,'start'=>0,'length'=>15]),['X-Requested-With'=>'XMLHttpRequest','Accept'=>'application/json'])->assertOk()->assertJsonPath('recordsFiltered',1)->assertJsonPath('data.0.code_display','F3-NEW-SPECIAL');
        $item=\App\Models\QuickQuiz::query()->where('code','F3-NEW-SPECIAL')->firstOrFail();
        $this->get(route('admin.learning.content-access',['kind'=>'qq','edit'=>$item->id]))->assertOk()->assertSee('Konfirmasi dan simpan')->assertSee('sg-classification-editor',false)->assertSee('data-sg-transition',false)->assertSee('data-sg-classification-submit',false)->assertSee('Belum ada perubahan klasifikasi.')->assertDontSee('data-content-access-table',false);
        $payload=['kind'=>'qq','id'=>$item->id,'access'=>'general','expected_access'=>'package'];
        $this->post(route('admin.learning.content-access.save'),$payload)->assertSessionHasErrors('confirmed');
        $this->post(route('admin.learning.content-access.save'),array_replace($payload,['expected_access'=>'general','confirmed'=>1]))->assertSessionHasErrors('access');
        $this->assertSame('package',$item->fresh()->entitlement_access);
        $this->post(route('admin.learning.content-access.save'),$payload+['confirmed'=>1])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('general',$item->fresh()->entitlement_access);
        $this->get(route('admin.packages.content-access'))->assertRedirect(route('admin.learning.content-access',['kind'=>'qq']));
        $navigation=\App\Support\AdminNavigation::forUser($admin,'admin.learning.content-access');
        $learning=collect($navigation)->firstWhere('id','learning');
        $this->assertTrue($learning['active']);
        $this->assertFalse(collect($navigation)->firstWhere('id','packages')['active']);
    }

    public function test_payment_confirmation_is_version_bound_private_and_only_created_on_approval(): void
    {
        $admin=$this->f['admin'];$user=$this->f['user'];
        $service=app(PackageUpgradeService::class);$r=$service->request($user,$this->f['focus']);
        $this->actingAs($user)->get(route('member.packages.request',$r))->assertOk()->assertSee('Pratinjau pesan WhatsApp')->assertDontSee('https://wa.me');
        $this->get(route('member.packages.request.receipt',$r))->assertNotFound();
        $data=['decision'=>'completed','reason'=>'Simulasi manual tanpa transaksi nyata','confirmed'=>1,'manual_verified'=>1];
        $this->actingAs($admin)->post(route('admin.packages.requests.decide',$r),$data)->assertSessionHasErrors('payment_method');
        $this->assertDatabaseCount('access_grants',0);
        $this->assertNull($r->fresh()->payment_confirmation);
        $this->post(route('admin.packages.requests.decide',$r),$data+['payment_method'=>'E-wallet (QA)'])->assertRedirect()->assertSessionHasNoErrors();
        $receipt=$r->fresh()->payment_confirmation;
        $this->assertSame(19000,$receipt['amount_idr']);$this->assertSame(30,$receipt['duration_days']);
        $this->assertSame('E-wallet (QA)',$receipt['method']);$this->assertTrue($receipt['qa']);
        $this->assertSame($r->reference,$receipt['reference']);
        $pdf=\App\Support\PaymentConfirmationPdf::render($receipt);
        $response=$this->get(route('admin.packages.requests.receipt',$r))->assertOk()->assertHeader('Content-Type','application/pdf')->assertHeader('Content-Disposition','attachment; filename="konfirmasi-pembayaran-'.$r->reference.'.pdf"');
        $this->assertStringStartsWith('%PDF-1.4',$response->getContent());
        $this->assertSame($pdf,$response->getContent());
        $this->post(route('admin.packages.requests.decide',$r),$data+['payment_method'=>'Metode lain'])->assertSessionHasErrors('request');
        $this->assertSame($receipt,$r->fresh()->payment_confirmation);
        $this->assertDatabaseCount('access_grants',1);
        $response=$this->actingAs($user)->get(route('member.packages.request.receipt',$r))->assertOk()->assertHeader('Content-Type','application/pdf');
        $this->assertSame($pdf,$response->getContent());
        $this->get(route('admin.packages.requests.receipt',$r))->assertForbidden();
        $other=User::factory()->create(['role'=>'participant','status'=>'active']);
        $this->actingAs($other)->get(route('member.packages.request.receipt',$r))->assertNotFound();
        $mail=new \App\Mail\PackagePaymentConfirmationMail($receipt);
        $this->assertStringContainsString('SIMULASI QA',$mail->render());
        $this->assertCount(1,$mail->attachments());
        $this->assertSame('application/pdf',$mail->attachments()[0]->mime);
        $this->assertSame('konfirmasi-pembayaran-'.$r->reference.'.pdf',$mail->attachments()[0]->as);
    }

    public function test_pilot_and_f3_cannot_be_enabled_together(): void
    {
        config(['pilot.mode'=>true]);
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        app(MemberEntitlementService::class)->enabled();
    }
}
