<?php
namespace Tests\Feature;

use App\Models\User;
use App\Services\{MemberTryoutService,ClassPracticeAttemptService,QuickQuizAttemptService};
use App\Support\PublicReference as Ref;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{DB,Schema};
use Tests\Fixtures\MemberEntitlementFixture;
use Tests\TestCase;

final class SiapegawaiPublicReferenceTest extends TestCase
{
    use RefreshDatabase;
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['entitlement.qa_mode'=>true,'identifiers.schema_ready'=>true,'identifiers.mode'=>'strict']);
    }
    public function test_uuid_schema_and_identity_are_persistent_unique_and_not_client_assigned(): void
    {
        foreach (Ref::TABLES as $table) {
            $this->assertTrue(Schema::hasColumn($table,'public_id'),$table);
            $this->assertTrue(Schema::hasIndex($table,'sg_public_id_unique','unique'),$table);
            $this->assertSame(0,DB::table($table)->whereNull('public_id')->count(),$table);
        }
        $chosen=Ref::uuid();
        $u=User::factory()->make(['role'=>'participant','status'=>'active']);
        $u->forceFill(['public_id'=>$chosen])->save();
        $this->assertTrue(Ref::isUuid($u->public_id));
        $this->assertNotSame($chosen,$u->public_id);
        $ref=$u->public_id; $id=$u->id;
        $u->update(['name'=>'Updated name']);
        $this->assertSame($ref,$u->fresh()->public_id);
        $this->assertSame($id,$u->fresh()->id);
        $other=User::factory()->create();
        $this->assertNotSame($ref,$other->public_id);
        $this->assertNull(Ref::id('User',(string)$id));
        $this->assertNull(Ref::id('Topic',$ref));
        $this->assertSame($id,Ref::id('User',$ref));
        $this->expectException(\LogicException::class);
        $u->forceFill(['public_id'=>Ref::uuid()])->save();
    }
    public function test_cat_uuid_boundary_and_legacy_history_are_owner_scoped(): void
    {
        $f=MemberEntitlementFixture::build();$user=$f['user'];$pkg=$f['cat'][3];
        $item=$pkg->items()->firstOrFail();$foreign=$f['cat'][0]->items()->firstOrFail();
        $this->actingAs($user)->post(route('member.tryouts.start',$pkg->id))->assertNotFound();
        $response=$this->post(Ref::url('member.tryouts.start',$pkg))->assertRedirect();
        $attempt=\App\Models\TryoutAttempt::query()->where('tryout_package_id',$pkg->id)->where('user_id',$user->id)->latest('id')->firstOrFail();
        $take=Ref::url('member.tryouts.take',$attempt);
        $response->assertRedirect($take);
        $this->get($take)->assertOk()->assertSee('data-item-id="'.$item->public_id.'"',false)->assertDontSee('data-item-id="'.$item->id.'"',false);
        $save=Ref::url('member.tryouts.save',$attempt);
        $this->patchJson($save,['item_id'=>$item->id,'answer'=>'A','flagged'=>false])->assertUnprocessable();
        $this->patchJson($save,['item_id'=>$foreign->public_id,'answer'=>'A','flagged'=>false])->assertUnprocessable();
        $this->patchJson($save,['item_id'=>$item->public_id,'answer'=>'A','flagged'=>false])->assertOk()->assertJson(['saved'=>true]);
        config(['identifiers.mode'=>'transition']);
        $this->patchJson(route('member.tryouts.save',$attempt->id),['item_id'=>$item->id,'answer'=>'A','flagged'=>false])->assertOk();
        config(['identifiers.mode'=>'strict']);
        $this->post(Ref::url('member.tryouts.submit',$attempt))->assertRedirect(Ref::url('member.tryouts.result',$attempt));
        $result=Ref::url('member.tryouts.result',$attempt);
        $legacy=route('member.tryouts.result',$attempt->id);
        $this->get($result)->assertOk();$this->get($legacy)->assertRedirect($result);
        $this->actingAs(User::factory()->create(['role'=>'participant','status'=>'active']))->get($result)->assertForbidden();
        $this->get($legacy)->assertForbidden()->assertHeaderMissing('Location');
        $this->patchJson($save,['item_id'=>$item->public_id,'answer'=>'B','flagged'=>false])->assertForbidden();
        $this->get(route('member.tryouts.result',Ref::uuid()))->assertNotFound();
    }
    public function test_quick_quiz_and_class_practice_resolve_pinned_items_and_reject_cross_context(): void
    {
        $f=MemberEntitlementFixture::build();$user=$f['user'];$class=$f['generalClass'];
        $qq=app(QuickQuizAttemptService::class);$a=$qq->start($user,$f['qq'][5],'f7-'.bin2hex(random_bytes(12)));$item=$qq->currentItem($a);
        $this->actingAs($user)->get(Ref::url('member.quick-quizzes.take',$a))->assertOk();
        $this->postJson(Ref::url('member.quick-quizzes.answer',$a),['item_id'=>$item->id,'answer'=>'A'])->assertUnprocessable();
        $this->postJson(Ref::url('member.quick-quizzes.answer',$a),['item_id'=>$item->public_id,'answer'=>'A'])->assertOk();
        $p=$class->practices()->create(['title'=>'F7 Practice','description'=>'Synthetic','duration_minutes'=>30,'max_attempts'=>2,'sort_order'=>1,'status'=>'published','published_at'=>now(),'created_by'=>$f['admin']->id]);
        $pin=$p->items()->create(['question_version_id'=>$item->question_version_id,'sort_order'=>1,'subject_code_snapshot'=>'TWK','subject_name_snapshot'=>'TWK','topic_name_snapshot'=>'Synthetic']);
        $b=app(ClassPracticeAttemptService::class)->start($user,$p);
        $params=['class'=>$class,'attempt'=>$b];
        $this->get(Ref::url('member.class-practices.take',$params))->assertOk();
        $this->get(Ref::url('member.class-practices.take',['class'=>$f['specialClass'],'attempt'=>$b]))->assertNotFound();
        $this->patchJson(Ref::url('member.class-practices.save',$params),['item_id'=>$pin->public_id,'answer'=>'A','flagged'=>false])->assertOk();
        $this->actingAs(User::factory()->create(['role'=>'participant','status'=>'active']))->get(Ref::url('member.quick-quizzes.take',$a))->assertForbidden();
        $this->get(Ref::url('member.class-practices.take',$params))->assertForbidden();
    }
    public function test_admin_directory_projects_uuid_and_role_guards_remain(): void
    {
        $admin=User::factory()->create(['role'=>'superadmin','status'=>'active']);
        $user=User::factory()->create(['role'=>'participant','status'=>'active']);
        $this->actingAs($admin);
        $rows=$this->getJson(route('admin.participants.index',['draw'=>1,'start'=>0,'length'=>10]),['X-Requested-With'=>'XMLHttpRequest'])->assertOk()->json('data');
        $row=collect($rows)->firstWhere('id',$user->public_id);
        $this->assertNotNull($row);
        $this->assertSame(Ref::url('admin.participants.show',$user),$row['detail_url']);
        $this->assertArrayNotHasKey('password',$row);
        $this->get(Ref::url('admin.participants.show',$user))->assertOk();
        $this->get(route('admin.participants.show',$user->id))->assertNotFound();
        $this->actingAs($user)->get(Ref::url('admin.participants.show',$user))->assertForbidden();
    }
    public function test_registered_route_reference_inventory_has_no_unmapped_resource_parameters(): void
    {
        $except=['token','batch','index','kind','domain'];
        $names=['seo.sitemap', 'home', 'questions.index', 'practice.intro', 'practice.take', 'practice.submit', 'practice.result', 'page.tentang', 'page.kontak', 'page.privasi', 'page.syarat-layanan', 'page.kelas', 'page.paket', 'google.callback', 'google.redirect', 'google.onboarding', 'google.onboarding.store', 'register', 'register.store', 'login', 'login.store', 'password.request', 'password.email', 'password.reset', 'password.update', 'logout', 'registration.whatsapp', 'registration.status', 'participant.invitation.accept', 'dashboard', 'member.packages.request.store', 'member.packages.requests.index', 'member.packages.request.receipt', 'member.packages.request', 'member.analytics.index', 'pilot.research', 'member.profile.edit', 'google.link', 'member.profile.update', 'member.profile.password', 'member.classes.index', 'member.classes.show', 'member.classes.material.media.pdf', 'member.classes.material.complete', 'member.class-practices.index', 'member.class-practices.media', 'member.class-practices.take', 'member.class-practices.save', 'member.class-practices.submit', 'member.class-practices.result', 'member.class-practices.review', 'member.class-practices.review.state', 'member.class-practices.show', 'member.class-practices.start', 'member.quick-quizzes.index', 'member.quick-quizzes.history', 'member.quick-quizzes.analytics', 'member.quick-quizzes.media', 'member.quick-quizzes.take', 'member.quick-quizzes.answer', 'member.quick-quizzes.next', 'member.quick-quizzes.result', 'member.quick-quizzes.review', 'member.quick-quizzes.review.mark', 'member.quick-quizzes.review.unmark', 'member.quick-quizzes.show', 'member.quick-quizzes.start', 'member.tryouts.index', 'member.tryouts.history', 'member.tryouts.start', 'member.tryouts.media', 'member.tryouts.take', 'member.tryouts.save', 'member.tryouts.submit', 'member.tryouts.result', 'member.tryouts.review', 'member.tryouts.review.state', 'admin.dashboard', 'admin.classes.index', 'admin.classes.store', 'admin.classes.edit', 'admin.classes.monitoring.index', 'admin.classes.monitoring.show', 'admin.classes.update', 'admin.classes.chapters.store', 'admin.classes.media.pdf', 'admin.classes.media.video', 'admin.classes.media.remove', 'admin.classes.media.download', 'admin.classes.material.store', 'admin.classes.material.update', 'admin.classes.material.publish', 'admin.classes.material.revision.start', 'admin.classes.material.revision.update', 'admin.classes.material.revision.publish', 'admin.classes.enroll', 'admin.classes.revoke', 'admin.class-practices.index', 'admin.class-practices.search', 'admin.class-practices.create', 'admin.class-practices.store', 'admin.class-practices.edit', 'admin.class-practices.update', 'admin.class-practices.publish', 'admin.class-practices.archive', 'admin.quick-quizzes.index', 'admin.quick-quizzes.search', 'admin.quick-quizzes.create', 'admin.quick-quizzes.store', 'admin.quick-quizzes.edit', 'admin.quick-quizzes.update', 'admin.quick-quizzes.revision.start', 'admin.quick-quizzes.publish', 'admin.quick-quizzes.archive', 'admin.qq-quota.index', 'admin.qq-quota.update', 'admin.security.edit', 'admin.packages.index', 'admin.packages.store', 'admin.packages.ordering', 'admin.packages.ordering.save', 'admin.packages.requests', 'admin.packages.requests.receipt', 'admin.packages.requests.decide', 'admin.learning.content-access', 'admin.learning.content-access.save', 'admin.packages.content-access', 'admin.packages.content-access.save', 'admin.packages.show', 'admin.packages.preview', 'admin.packages.draft.update', 'admin.packages.revision', 'admin.packages.publish', 'admin.packages.discard', 'admin.packages.availability', 'admin.site-settings.index', 'admin.site-settings.preview', 'admin.site-settings.update', 'admin.account-emails.index', 'admin.account-emails.preview', 'admin.account-emails.test', 'admin.account-emails.retry', 'admin.account-emails.resend', 'admin.security.password', 'admin.participants.index', 'admin.participants.create', 'admin.participants.store', 'admin.participants.invitation.resend', 'pilot.revoke', 'admin.participants.show', 'admin.participants.plan', 'admin.participants.status', 'registration.index', 'registration.show', 'registration.decide', 'staff.activation.form','staff.activation.accept','admin.administrators.index','admin.administrators.create','admin.administrators.store','admin.administrators.show','admin.administrators.resend','admin.administrators.status', 'admin.bulk-assignment.search', 'admin.bulk-assignment.preview', 'admin.bulk-assignment.confirm', 'questions.import.index', 'questions.import.upload', 'questions.import.zip-template', 'questions.import.template', 'questions.import.references', 'questions.import.show', 'questions.import.media-preview', 'questions.import.errors', 'questions.import.confirm', 'questions.import.discard', 'questions.qc.index', 'questions.qc.show', 'questions.qc.mark', 'questions.admin.index', 'questions.admin.create', 'questions.admin.store', 'questions.admin.edit', 'questions.admin.update', 'questions.admin.publish', 'questions.admin.discard-draft', 'questions.admin.archive', 'questions.admin.start-revision', 'questions.admin.media.upload', 'questions.admin.media.reorder', 'questions.admin.media.detach', 'questions.admin.media.metadata', 'questions.admin.media.preview', 'subjects.admin.index', 'subjects.admin.store', 'subjects.admin.show', 'subjects.admin.update', 'subjects.admin.destroy', 'subjects.admin.topics.store', 'subjects.admin.topics.update', 'subjects.admin.topics.destroy', 'tryouts.admin.index', 'tryouts.admin.search', 'tryouts.admin.create', 'tryouts.admin.store', 'tryouts.admin.edit', 'tryouts.admin.update', 'tryouts.admin.publish', 'tryouts.admin.archive'];
        $names=array_merge($names,['member.feedback.index','member.feedback.store','admin.feedback.index','admin.feedback.show','admin.feedback.status','admin.feedback.note']);
        foreach ($names as $name) {
            $route=\Illuminate\Support\Facades\Route::getRoutes()->getByName($name);
            $this->assertNotNull($route,$name);
            foreach($route->parameterNames() as $key) {
                if(in_array($key,$except,true)) continue;
                if($key==='feedback' && (str_starts_with($name,'member.feedback.')||str_starts_with($name,'admin.feedback.'))){$this->assertStringContainsString('FeedbackController',$route->getActionName());continue;}
                $this->assertArrayHasKey($key,Ref::ROUTES[$name]??[],$name.':'.$key);
            }
        }
        foreach(Ref::ROUTES as $name=>$parameters) {
            $route=\Illuminate\Support\Facades\Route::getRoutes()->getByName($name);
            $this->assertNotNull($route,$name);
            foreach($parameters as $key=>$type){$this->assertContains($key,$route->parameterNames());$this->assertTrue($type==='@domain'||isset(Ref::TABLES[$type]));}
        }
    }
}
