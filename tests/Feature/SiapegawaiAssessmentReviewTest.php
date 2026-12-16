<?php

namespace Tests\Feature;

use App\Models\{AuditLog, ClassEnrollment, ClassPractice, TryoutPackage, User};
use App\Services\{AssessmentReviewService, ClassPracticeAttemptService, MemberTryoutService};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Fixtures\MemberEntitlementFixture;
use Tests\TestCase;

final class SiapegawaiAssessmentReviewTest extends TestCase
{
    use RefreshDatabase;
    private array $f;
    private TryoutPackage $package;
    private ClassPractice $practice;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['entitlement.qa_mode'=>true]);
        $this->f = MemberEntitlementFixture::build();
        $this->package = $this->f['cat'][3];
        $this->practice = $this->f['generalClass']->practices()->create(['title'=>'Latihan F6', 'description'=>'Fixture sintetis', 'duration_minutes'=>30, 'max_attempts'=>2, 'sort_order'=>1, 'status'=>'published', 'published_at'=>now(), 'created_by'=>$this->f['admin']->id]);
        $pins = $this->f['qq'][0]->currentVersion->items()->take(4)->get();
        foreach ($pins as $i=>$pin) {
            $values = ['question_version_id'=>$pin->question_version_id,'sort_order'=>$i+1,'subject_code_snapshot'=>'TWK','subject_name_snapshot'=>'TWK','topic_name_snapshot'=>$i<2?'Integritas snapshot':'Nasionalisme snapshot'];
            if ($i===0) $this->package->items()->firstOrFail()->update($values);
            else $this->package->items()->create($values);
            $this->practice->items()->create($values);
        }
    }

    private function finished(string $domain): array
    {
        $cat = $domain==='cat'; $user=$this->f['user'];
        $service = $cat ? app(MemberTryoutService::class) : app(ClassPracticeAttemptService::class);
        $parent = $cat ? $this->package : $this->practice;
        $attempt=$service->start($user,$parent);$items=$parent->items()->get();
        $service->save($attempt,$items[0]->id,'A',false);
        $service->save($attempt,$items[1]->id,'B',true);
        $service->save($attempt,$items[2]->id,null,false);
        // Item 4 deliberately has no answer row.
        return [$service->submit($attempt),$items];
    }

    private function params(string $domain,$attempt): array
    {
        return ($domain==='cat'?[]:['class'=>$this->f['generalClass']])+['attempt'=>$attempt];
    }

    private function url(string $domain,$attempt,array $extra=[],bool $state=false): string
    {
        return route(($domain==='cat'?'member.tryouts':'member.class-practices').($state?'.review.state':'.result'),$this->params($domain,$attempt)+$extra+($state?[]:['filter'=>'tersisa']));
    }

    private function immutable(): array
    {
        return collect(['tryout_attempts','tryout_attempt_answers','class_practice_attempts','class_practice_answers','quick_quiz_attempts','quick_quiz_attempt_answers','qq_quota_usages','qq_daily_quota_counters','learning_material_progress','access_grants'])
            ->mapWithKeys(fn($table)=>[$table=>DB::table($table)->orderBy('id')->get()->toJson()])->all();
    }

    public function test_cat_and_class_review_counts_filters_persistence_and_read_only_lifecycle(): void
    {
        $user=$this->f['user'];$this->actingAs($user);
        foreach(['cat','class'] as $domain) {
            [$attempt,$items]=$this->finished($domain);$url=$this->url($domain,$attempt);$before=$this->immutable();
            $auditBefore=AuditLog::count();
            $prefix=$domain==='cat'?'member.tryouts':'member.class-practices';
            $legacy=route($prefix.'.review',$this->params($domain,$attempt)+['filter'=>'kosong']);
            $this->get($legacy)->assertRedirect($this->url($domain,$attempt,['filter'=>'kosong']).'#pembahasan');
            $unified=$this->get(route($prefix.'.result',$this->params($domain,$attempt)))->assertOk()->assertSee('Hasil per materi pada percobaan ini')->assertSee('Progres ulasan')->assertSee('Pembahasan jawaban')->assertSee('data-sg-back-to-top',false)->assertDontSee('Kembali ke hasil');
            $this->assertCount(4,$unified->viewData('cards'));
            $this->assertSame(1,substr_count($unified->getContent(),'id="pembahasan"'));
            $this->assertStringContainsString('class="button button-outline" type="submit" data-f6-mark',$unified->getContent());
            $response=$this->get($url)->assertOk()->assertSee('Progres ulasan')->assertSee('Tidak dijawab');
            $this->assertStringContainsString('no-store',$response->headers->get('Cache-Control'));
            $this->assertStringContainsString('noindex',$response->headers->get('X-Robots-Tag'));
            $this->assertSame(['perlu'=>3,'ditinjau'=>0,'tersisa'=>3,'salah'=>1,'kosong'=>2,'benar'=>1,'unavailable'=>0,'semua'=>4],$response->viewData('counts'));
            $this->assertCount(3,$response->viewData('cards'));
            $this->assertCount(2,$response->viewData('topics'));
            $topic=$response->viewData('topics')->first();
            $this->assertCount(2,$this->get($this->url($domain,$attempt,['filter'=>'kosong','topic'=>$topic['key']]))->assertOk()->viewData('cards'));
            $this->assertSame($auditBefore,AuditLog::count());
            $this->assertSame($before,$this->immutable());
            $state=$this->url($domain,$attempt,['item'=>$items[3]->id],true);
            $this->post($state,['reviewed'=>'1'])->assertRedirect($this->url($domain,$attempt).'#pembahasan');
            $this->post($state,['reviewed'=>'1'])->assertRedirect();
            $this->assertSame($auditBefore+1,AuditLog::count());
            $this->assertCount(1,$this->get($this->url($domain,$attempt,['filter'=>'ditinjau']))->assertOk()->viewData('cards'));
            $this->assertSame(2,$this->get($url)->assertOk()->viewData('counts')['tersisa']);
            $this->post($state,['reviewed'=>'0'])->assertRedirect();
            $this->post($state,['reviewed'=>'0'])->assertRedirect();
            $this->assertSame($auditBefore+2,AuditLog::count());
            $this->assertSame(3,$this->get($url)->assertOk()->viewData('counts')['tersisa']);
            $this->post($this->url($domain,$attempt,['item'=>$items[0]->id],true),['reviewed'=>'1'])->assertStatus(422);
            $this->assertSame($before,$this->immutable());
        }
    }

    public function test_ownership_active_status_wrong_class_and_foreign_pin_are_rejected(): void
    {
        $user=$this->f['user'];$cat=app(MemberTryoutService::class)->start($user,$this->package);
        $this->actingAs($user)->get(route('member.tryouts.review',$cat))->assertNotFound();
        $this->post($this->url('cat',$cat,['item'=>$this->package->items()->firstOrFail()->id],true),['reviewed'=>'1'])->assertNotFound();
        $cat=app(MemberTryoutService::class)->submit($cat);
        $foreign=$this->f['cat'][0]->items()->firstOrFail();
        $this->post($this->url('cat',$cat,['item'=>$foreign->id],true),['reviewed'=>'1'])->assertNotFound();
        $running=app(ClassPracticeAttemptService::class)->start($user,$this->practice);
        $this->get(route('member.class-practices.review',[$this->f['generalClass'],$running]))->assertNotFound();
        $this->post($this->url('class',$running,['item'=>$this->practice->items()->firstOrFail()->id],true),['reviewed'=>'1'])->assertNotFound();
        [$practice,$items]=$this->finished('class');
        $this->get(route('member.class-practices.review',[$this->f['specialClass'],$practice]))->assertNotFound();
        $this->actingAs(User::factory()->create(['role'=>'participant','status'=>'active']))->get($this->url('cat',$cat))->assertForbidden();
        $this->post($this->url('class',$practice,['item'=>$items[3]->id],true),['reviewed'=>'1'])->assertForbidden();
        $this->actingAs($this->f['admin'])->get($this->url('cat',$cat))->assertForbidden();
        $this->actingAs($user);
        ClassEnrollment::query()->create(['class_id'=>$this->f['generalClass']->id,'user_id'=>$user->id,'status'=>'revoked']);
        $this->get($this->url('class',$practice))->assertNotFound();
        $this->post($this->url('class',$practice,['item'=>$items[3]->id],true),['reviewed'=>'1'])->assertNotFound();
        $this->get(route('dashboard'))->assertOk()->assertDontSee('data-f6-dashboard-review="class"',false);
    }

    public function test_snapshot_and_dashboard_survive_version_change_and_hide_completed_review(): void
    {
        $user=$this->f['user'];[$attempt,$items]=$this->finished('cat');$this->actingAs($user);
        $item=$items[1];$old=$item->version;$question=$old->question;
        $new=$question->versions()->create(['version_number'=>2,'body'=>'Pengganti tidak boleh muncul F6','explanation'=>'Pembahasan baru','review_status'=>'published','published_at'=>now()]);
        $question->update(['current_version_id'=>$new->id]);
        $this->get($this->url('cat',$attempt,['filter'=>'salah']))->assertOk()->assertSee($old->body)->assertDontSee('Pengganti tidak boleh muncul F6');
        $this->get(route('dashboard'))->assertOk()->assertSee('data-f6-dashboard-review="cat"',false)->assertSee($this->url('cat',$attempt),false);
        foreach($items->slice(1) as $pin) app(AssessmentReviewService::class)->setReviewed($attempt,(int)$pin->id,(int)$user->id,null,true);
        $this->get(route('dashboard'))->assertOk()->assertDontSee('data-f6-dashboard-review="cat"',false);
    }

    public function test_marks_are_attempt_scoped_and_timed_out_attempt_can_be_reviewed(): void
    {
        $user=$this->f['user'];[$first,$items]=$this->finished('cat');$service=app(MemberTryoutService::class);$second=$service->start($user,$this->package);
        $second->update(['expires_at'=>now()->subSecond()]);$second=$service->expire($second);
        $this->assertSame('timed_out',$second->status);
        $review=app(AssessmentReviewService::class);$review->setReviewed($first,(int)$items[3]->id,(int)$user->id,null,true);
        $this->assertSame(1,$review->overview($first,(int)$user->id)['counts']['ditinjau']);
        $this->assertSame(0,$review->overview($second,(int)$user->id)['counts']['ditinjau']);
        $this->assertSame(4,$review->overview($second,(int)$user->id)['counts']['kosong']);
    }

    public function test_legacy_mode_and_pilot_scope_remain_separate(): void
    {
        $user=$this->f['user'];[$cat,$catItems]=$this->finished('cat');[$practice,$items]=$this->finished('class');
        config(['entitlement.qa_mode'=>false]);
        $this->actingAs($user)->get($this->url('cat',$cat))->assertOk();
        $this->get($this->url('class',$practice))->assertNotFound();
        ClassEnrollment::query()->create(['class_id'=>$this->f['generalClass']->id,'user_id'=>$user->id,'status'=>'active','approved_by'=>$this->f['admin']->id,'approved_at'=>now()]);
        $this->get($this->url('class',$practice))->assertOk();
        $this->post($this->url('class',$practice,['item'=>$items[3]->id],true),['reviewed'=>'1'])->assertRedirect();
        $now=now('UTC');
        config(['pilot.mode'=>true,'pilot.edition_version_id'=>$this->f['qq'][0]->current_version_id,
            'pilot.cohort_code'=>'QA-F6','pilot.max_participants'=>8,'pilot.window_start'=>$now->copy()->subDay()->format('Y-m-d\TH:i:s\Z'),
            'pilot.window_end'=>$now->copy()->addDays(6)->format('Y-m-d\TH:i:s\Z'),
            'mail.default'=>'array','siapegawai.registration_enabled'=>false,'siapegawai.google_auth_enabled'=>false,'siapegawai.account_email_enabled'=>false]);
        $this->assertTrue(app(\App\Services\PilotAccessService::class)->coherent());
        $this->get($this->url('cat',$cat))->assertNotFound();
        $this->post($this->url('cat',$cat,['item'=>$catItems[3]->id],true),['reviewed'=>'1'])->assertNotFound();
        $this->get($this->url('class',$practice))->assertNotFound();
        $this->post($this->url('class',$practice,['item'=>$items[3]->id],true),['reviewed'=>'0'])->assertNotFound();
    }

}
