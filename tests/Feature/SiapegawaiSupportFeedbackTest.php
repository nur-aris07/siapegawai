<?php
namespace Tests\Feature;
use App\Models\{User,SupportFeedback,SupportFeedbackEvent,AuditLog};
use App\Services\{SupportFeedbackService as Support,SupportAvailability};
use App\Support\PublicReference;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{DB,Schema};
use Tests\TestCase;
final class SiapegawaiSupportFeedbackTest extends TestCase {
    use RefreshDatabase;
    protected function setUp():void{parent::setUp();$this->withoutVite();config(['support.feedback_enabled'=>true,'support.whatsapp_enabled'=>false]);}
    private function actor(string $role='participant',string $status='active'):User{return User::factory()->create(['role'=>$role,'status'=>$status]);}
    private function payload(array $extra=[]):array{return $extra+['submission_key'=>PublicReference::uuid(),'category'=>'technical','area'=>'qq','subject'=>'Masukan sintetis 100%_','body'=>'Deskripsi masalah sintetis yang cukup panjang.'];}
    private function createFeedbackFixture(User $u,array $extra=[]):SupportFeedback{return app(Support::class)->create($u,(int)$u->admin_security_version,$this->payload($extra));}
    private function admin(SupportFeedback $f,string $action='show'):string{return route('admin.feedback.'.$action,$f->public_id);}
    private function ajax(array $extra=[]){return $this->getJson(route('admin.feedback.index',$extra+['draw'=>1,'start'=>0,'length'=>15,'order'=>[['column'=>4,'dir'=>'desc']],'search'=>['value'=>'']]),['X-Requested-With'=>'XMLHttpRequest']);}
    public function test_disabled_and_missing_schema_readiness_and_role_guards():void {
        $a=$this->actor();$this->get(route('member.feedback.index'))->assertRedirect(route('login'));
        $this->actingAs($a)->get(route('member.feedback.index'))->assertOk();
        config(['support.feedback_enabled'=>false]);$this->get(route('member.feedback.index'))->assertNotFound();$this->get(route('dashboard'))->assertOk()->assertDontSee('Bantuan &amp; Feedback',false);
        config(['support.feedback_enabled'=>true]);$this->assertTrue(app(SupportAvailability::class)->ready());
    }
    public function test_create_duplicate_validation_and_no_participant_tracking():void {
        $a=$this->actor();$b=$this->actor();$p=$this->payload();$this->actingAs($a)->post(route('member.feedback.store'),$p)->assertRedirect(route('member.feedback.index'))->assertSessionHas('feedback_received',true);$f=SupportFeedback::where('user_id',$a->id)->sole();
        $this->assertTrue(PublicReference::isUuid($f->public_id));$this->assertSame('new',$f->status);
        $this->get(route('member.feedback.index'))->assertOk()->assertSee('Feedback berhasil diterima.')->assertDontSee($f->reference)->assertDontSee($f->public_id)->assertDontSee($p['subject'])->assertDontSee($p['body'])->assertHeader('Referrer-Policy','no-referrer');
        $this->post(route('member.feedback.store'),$p)->assertRedirect(route('member.feedback.index'));$this->assertDatabaseCount('support_feedback',1);$this->assertDatabaseCount('support_feedback_events',1);$this->assertDatabaseHas('audit_logs',['action'=>'support.feedback.created','subject_id'=>$f->id]);
        $this->post(route('member.feedback.store'),array_replace($p,['subject'=>'Changed subject']))->assertStatus(409);
        $this->post(route('member.feedback.store'),$this->payload(['user_id'=>$b->id]))->assertStatus(422)->assertSessionMissing('_old_input.body');
        $this->get('/bantuan/'.$f->public_id)->assertNotFound();$this->get('/bantuan/kirim')->assertNotFound();$this->get('/bantuan/1')->assertNotFound();$this->get($this->admin($f))->assertForbidden();
        $this->actingAs($b)->get('/bantuan/'.$f->public_id)->assertNotFound();$this->get(route('member.feedback.index'))->assertDontSee($f->reference)->assertDontSee($p['body']);
        $op=$this->actor('operational_admin');$this->actingAs($op);foreach(['legacy','transition','strict'] as $mode){config(['identifiers.mode'=>$mode,'identifiers.schema_ready'=>true]);$this->get($this->admin($f))->assertOk();$this->get(route('admin.feedback.show',$f->id))->assertNotFound();$this->get(route('admin.feedback.show',$f->reference))->assertNotFound();}
        foreach(['member.feedback.create','member.feedback.show','admin.feedback.reply','admin.feedback.escalate'] as $name)$this->assertFalse(\Illuminate\Support\Facades\Route::has($name));
    }
    public function test_internal_review_note_and_decision_required_before_terminal_closure():void {
        $a=$this->actor();$f=$this->createFeedbackFixture($a);$op=$this->actor('operational_admin');$root=$this->actor('superadmin');$this->actingAs($op);
        $close=['confirmed'=>1,'status'=>'closed','decision'=>'backlog','body'=>'Dicatat untuk perbaikan sintetis.'];
        $this->post($this->admin($f,'status'),$close+['revision'=>1])->assertStatus(409);
        $this->post($this->admin($f,'status'),['revision'=>1,'confirmed'=>1,'status'=>'reviewed'])->assertRedirect();
        $this->post($this->admin($f,'note'),['revision'=>1,'confirmed'=>1,'body'=>'Stale note'])->assertStatus(409);
        $this->post($this->admin($f,'note'),['revision'=>2,'confirmed'=>1,'body'=>'<script>PRIVATE_SYNTHETIC_NOTE</script>'])->assertRedirect();
        $this->get($this->admin($f))->assertSee('PRIVATE_SYNTHETIC_NOTE')->assertDontSee('<script>PRIVATE_SYNTHETIC_NOTE</script>',false);
        foreach([['decision'=>null],['decision'=>'invalid'],['body'=>'short'],['body'=>null]] as $change)$this->post($this->admin($f,'status'),array_replace($close+['revision'=>3],$change))->assertStatus(422);
        $this->assertSame('reviewed',$f->fresh()->status);$this->assertSame(3,$f->fresh()->revision);
        $this->post($this->admin($f,'status'),$close+['revision'=>3])->assertRedirect();
        $this->post($this->admin($f,'note'),['revision'=>4,'confirmed'=>1,'body'=>'Denied terminal'])->assertStatus(409);
        $this->post($this->admin($f,'status'),['revision'=>4,'confirmed'=>1,'status'=>'reviewed'])->assertStatus(409);
        $this->assertSame('closed',$f->fresh()->status);$this->assertNotNull($f->fresh()->closed_at);$this->assertDatabaseCount('support_feedback_events',4);
        $this->assertDatabaseHas('support_feedback_events',['feedback_id'=>$f->id,'kind'=>'status_changed','to_status'=>'closed','decision'=>'backlog','body'=>$close['body']]);
        $this->actingAs($root)->get($this->admin($f))->assertSee('Dicatat ke backlog')->assertSee('PRIVATE_SYNTHETIC_NOTE')->assertSee($close['body']);
        $this->actingAs($a)->get(route('member.feedback.index'))->assertOk()->assertDontSee('PRIVATE_SYNTHETIC_NOTE')->assertDontSee($close['body'])->assertDontSee($f->reference);$this->get('/bantuan/'.$f->public_id)->assertNotFound();
        $this->assertStringNotContainsString('PRIVATE_SYNTHETIC',json_encode(AuditLog::where('subject_type','support_feedback')->get(),JSON_THROW_ON_ERROR));
        $this->assertStringNotContainsString($close['body'],json_encode(AuditLog::where('subject_type','support_feedback')->get(),JSON_THROW_ON_ERROR));
    }
    public function test_ajax_role_scope_literal_search_wib_dates_bounded_order_and_page():void {
        $a=$this->actor();$op=$this->actor('operational_admin');$root=$this->actor('superadmin');
        $target=$this->createFeedbackFixture($a);$target->forceFill(['created_at'=>'2026-12-16 17:00:00'])->save();
        for($i=0;$i<31;$i++)$this->createFeedbackFixture($a,['subject'=>'Synthetic report '.str_pad((string)$i,2,'0',STR_PAD_LEFT),'category'=>'suggestion']);
        $hidden=$this->createFeedbackFixture($a,['category'=>'other','subject'=>'Hidden private report']);
        $this->actingAs($op);$one=$this->ajax()->assertOk()->assertJsonPath('recordsTotal',32)->assertJsonCount(15,'data')->json('data');
        $two=$this->ajax(['start'=>15])->assertOk()->assertJsonCount(15,'data')->json('data');$this->assertSame([],array_intersect(array_column($one,'reference'),array_column($two,'reference')));
        $row=$this->ajax(['search'=>['value'=>'100%_']])->assertOk()->assertJsonPath('recordsFiltered',1)->json('data.0');$this->assertSame($target->reference,$row['reference']);$keys=array_keys($row);sort($keys);$this->assertSame(['category','created_at','detail_url','reference','status','subject','updated_at'],$keys);
        $this->ajax(['from'=>'2026-12-17','to'=>'2026-12-17','category'=>'technical'])->assertOk()->assertJsonPath('recordsFiltered',1);
        $this->ajax(['category'=>'other'])->assertOk()->assertJsonPath('recordsFiltered',0);$this->get($this->admin($hidden))->assertNotFound();
        $this->ajax(['length'=>-1])->assertUnprocessable();$this->ajax(['order'=>[['column'=>99,'dir'=>'desc']]])->assertUnprocessable();
        $this->actingAs($root);$this->ajax(['category'=>'other'])->assertOk()->assertJsonPath('recordsTotal',33)->assertJsonPath('recordsFiltered',1);
    }
    public function test_audit_failure_rolls_back_and_epoch_recheck():void {
        $a=$this->actor();$s=app(Support::class);$f=$this->createFeedbackFixture($a);$op=$this->actor('operational_admin');
        AuditLog::creating(static function(AuditLog $a){if($a->action==='support.feedback.internal_note')throw new \RuntimeException('Synthetic audit failure');});
        try{$s->mutate($op,0,$f->public_id,'note',['revision'=>1,'confirmed'=>1,'body'=>'Rollback note']);$this->fail('Expected audit failure');}catch(\RuntimeException $e){$this->assertSame('Synthetic audit failure',$e->getMessage());}
        $this->assertSame(1,$f->fresh()->revision);$this->assertDatabaseCount('support_feedback_events',1);
        $op->forceFill(['admin_security_version'=>1])->save();try{$s->mutate($op,0,$f->public_id,'note',['revision'=>1,'confirmed'=>1,'body'=>'Stale actor']);$this->fail('Expected denial');}catch(\Symfony\Component\HttpKernel\Exception\HttpException $e){$this->assertSame(403,$e->getStatusCode());}
    }
    public function test_create_throttle_and_other_restricted():void {
        $a=$this->actor();$this->actingAs($a);for($i=0;$i<5;$i++)$this->post(route('member.feedback.store'),$this->payload(['category'=>'other']))->assertRedirect();
        $draft=$this->payload(['subject'=>'Draft <script>literal</script>','body'=>'Deskripsi sintetis yang belum terkirim.']);
        $this->post(route('member.feedback.store'),$draft)->assertStatus(429)->assertHeader('Retry-After')->assertSee('data-support-throttled',false)->assertSee('Feedback belum terkirim.')->assertSee($draft['subject'])->assertSee($draft['body'])->assertSee($draft['submission_key'])->assertDontSee($draft['subject'],false)->assertDontSee('Feedback berhasil diterima.')->assertSessionMissing('_old_input.body');
        $this->assertDatabaseCount('support_feedback',5);$this->assertDatabaseCount('support_feedback_events',5);$this->assertSame(5,AuditLog::where('action','support.feedback.created')->count());$this->assertSame(5,SupportFeedback::where('restricted',true)->count());
        $op=$this->actor('operational_admin');$root=$this->actor('superadmin');$restricted=SupportFeedback::firstOrFail();$this->actingAs($op)->get($this->admin($restricted))->assertNotFound();$this->post($this->admin($restricted,'note'),['revision'=>1,'confirmed'=>1,'body'=>'Denied'])->assertNotFound();$this->actingAs($root)->get($this->admin($restricted))->assertOk();
        foreach(['fixed','no_action'] as $decision){$f=$this->createFeedbackFixture($a,['category'=>'experience']);$this->post($this->admin($f,'status'),['revision'=>1,'confirmed'=>1,'status'=>'reviewed'])->assertRedirect();$this->post($this->admin($f,'status'),['revision'=>2,'confirmed'=>1,'status'=>'closed','decision'=>$decision,'body'=>'Keputusan sintetis untuk pengujian.'])->assertRedirect();$this->assertDatabaseHas('support_feedback_events',['feedback_id'=>$f->id,'to_status'=>'closed','decision'=>$decision]);}
    }
    public function test_silent_feedback_daily_throttle_and_recovery_are_account_scoped():void {
        $a=$this->actor();$b=$this->actor();$this->actingAs($a);
        $this->get(route('member.feedback.index'))->assertOk()->assertDontSee('data-support-throttled',false)->assertDontSee('terlalu banyak percobaan pengiriman');
        for($window=0;$window<4;$window++){
            if($window>0)$this->travel(11)->minutes();
            for($i=0;$i<5;$i++)$this->post(route('member.feedback.store'),$this->payload())->assertRedirect(route('member.feedback.index'));
        }
        $this->travel(11)->minutes();
        $draft=$this->payload();
        $this->post(route('member.feedback.store'),$draft)->assertStatus(429)->assertHeader('Retry-After')->assertSee('data-support-throttled',false)->assertSee($draft['submission_key']);
        $this->postJson(route('member.feedback.store'),$draft)->assertStatus(429)->assertHeader('Retry-After')->assertJsonPath('message','Feedback belum dapat dikirim karena terlalu banyak percobaan pengiriman. Silakan coba lagi nanti.');
        $this->assertDatabaseCount('support_feedback',20);$this->assertDatabaseCount('support_feedback_events',20);$this->assertSame(20,AuditLog::where('action','support.feedback.created')->count());
        $this->get(route('member.feedback.index'))->assertOk()->assertDontSee('data-support-throttled',false);
        $this->actingAs($b)->post(route('member.feedback.store'),$this->payload())->assertRedirect(route('member.feedback.index'));
        $this->travel(1)->days();
        $this->actingAs($a)->post(route('member.feedback.store'),$draft)->assertRedirect(route('member.feedback.index'))->assertSessionHas('feedback_received',true);
        $this->assertDatabaseCount('support_feedback',22);$this->assertDatabaseCount('support_feedback_events',22);$this->travelBack();
    }
}
