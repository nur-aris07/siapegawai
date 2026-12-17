<?php
namespace Tests\Feature;
use App\Models\{User,AuditLog};
use App\Notifications\AdministratorInvitation;
use App\Support\PublicReference as Ref;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Notification,Password,Hash};
use Tests\TestCase;
final class SiapegawaiAdministratorAccountTest extends TestCase
{
    use RefreshDatabase;
    private function actor($role='superadmin'): User {return User::factory()->create(['role'=>$role,'status'=>'active']);}
    private function critical():array {return ['current_password'=>'password','reason'=>'Operasional pengujian sintetis.','confirmed'=>1];}
    private function invite(bool $mail=false):array
    {
        config(['accounts.staff_invitation_mail'=>$mail]); Notification::fake();
        $root=$this->actor();$this->actingAs($root)->post(route('admin.administrators.store'),$this->critical()+['name'=>'Admin Uji','email'=>'STAFF@example.test'])->assertRedirect();
        return [$root,User::where('email','staff@example.test')->sole()];
    }
    public function test_disabled_delivery_creates_only_pending_staff_and_no_participant_artifacts():void
    {
        [$root,$staff]=$this->invite();
        $this->assertSame('operational_admin',$staff->role);$this->assertSame('pending',$staff->status);
        Notification::assertNothingSent();$this->assertDatabaseCount('access_grants',0);$this->assertDatabaseCount('consent_records',0);$this->assertDatabaseCount('registration_requests',0);
        $this->get(Ref::url('admin.administrators.show',$staff))->assertOk()->assertSee('Diundang');
        $this->assertDatabaseHas('audit_logs',['subject_id'=>$staff->id,'action'=>'administrator.invitation_disabled']);
        $this->post(route('admin.administrators.store'),$this->critical()+['name'=>'Duplicate','email'=>$staff->email])->assertSessionHasErrors('email');
        $this->post(route('admin.administrators.store'),$this->critical()+['name'=>'Injected','email'=>'inject@example.test','role'=>'superadmin'])->assertSessionHasErrors('role');
    }
    public function test_invitation_resend_expiry_purpose_and_single_use_activation():void
    {
        [$root,$staff]=$this->invite(true);
        $first=Notification::sent($staff,AdministratorInvitation::class)->sole()->token;
        $this->travel(61)->seconds();
        $this->post(Ref::url('admin.administrators.resend',$staff),$this->critical())->assertRedirect();
        $second=Notification::sent($staff,AdministratorInvitation::class)->last()->token;
        $this->assertNotSame($first,$second);$this->assertFalse(Password::tokenExists($staff,$first));
        $this->post(route('logout'));$fields=['email'=>$staff->email,'password'=>'StaffSynthetic123','password_confirmation'=>'StaffSynthetic123'];
        $this->post(route('password.email'),['email'=>$staff->email])->assertRedirect();
        $this->post(route('password.update'),$fields+['token'=>$second])->assertSessionHasErrors('email');
        $this->post(route('staff.activation.accept'),$fields+['token'=>$first])->assertSessionHasErrors('email');
        $this->get(route('staff.activation.form',['token'=>$second,'email'=>$staff->email]))->assertOk()->assertHeader('Referrer-Policy','no-referrer');
        $this->post(route('staff.activation.accept'),$fields+['token'=>$second])->assertRedirect(route('login'));$this->assertGuest();
        $this->assertSame('active',$staff->fresh()->status);$this->assertFalse(Password::tokenExists($staff,$second));
        $this->post(route('staff.activation.accept'),$fields+['token'=>$second])->assertSessionHasErrors('email');
        $this->post(route('login.store'),['email'=>$staff->email,'password'=>'StaffSynthetic123'])->assertRedirect();
        $this->get(route('admin.dashboard'))->assertOk();$this->get(route('admin.administrators.index'))->assertForbidden();$this->get(route('registration.index'))->assertForbidden();$this->get(route('dashboard'))->assertForbidden();
    }
    public function test_staff_token_expiry_and_wrong_account_do_not_activate():void
    {
        [$root,$staff]=$this->invite(true);$token=Notification::sent($staff,AdministratorInvitation::class)->sole()->token;
        $this->post(route('logout'));$this->travel(61)->minutes();
        $this->post(route('staff.activation.accept'),['token'=>$token,'email'=>$staff->email,'password'=>'StaffSynthetic123','password_confirmation'=>'StaffSynthetic123'])->assertSessionHasErrors('email');
        $this->assertSame('pending',$staff->fresh()->status);
    }
    public function test_superadmin_protected_and_staff_suspend_restore_requires_fresh_session():void
    {
        $root=$this->actor();$staff=$this->actor('operational_admin');$other=$this->actor();$this->actingAs($root);
        $this->post(Ref::url('admin.administrators.status',$other),$this->critical()+['action'=>'suspend'])->assertNotFound();
        $this->post(Ref::url('admin.administrators.status',$staff),['current_password'=>'wrong','reason'=>'Operasional pengujian sintetis.','confirmed'=>1,'action'=>'suspend'])->assertSessionHasErrors('current_password');
        $token=Password::createToken($staff);$url=Ref::url('admin.administrators.status',$staff);
        $this->post($url,$this->critical()+['action'=>'suspend'])->assertRedirect();$this->assertFalse(Password::tokenExists($staff,$token));
        $this->post($url,$this->critical()+['action'=>'restore'])->assertRedirect();$this->assertSame(2,(int)$staff->fresh()->admin_security_version);
        $this->actingAs($staff)->withSession(['siapegawai_admin_security_version'=>0])->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->post(route('login.store'),['email'=>$staff->email,'password'=>'password'])->assertRedirect();$this->get(route('admin.dashboard'))->assertOk();
    }
    public function test_strict_uuid_routes_and_role_boundary():void
    {
        config(['identifiers.mode'=>'strict','identifiers.schema_ready'=>true]);$root=$this->actor();$staff=$this->actor('operational_admin');$this->actingAs($root);
        $this->get(Ref::url('admin.administrators.show',$staff))->assertOk();
        $this->post(route('admin.administrators.status',$staff->id),$this->critical()+['action'=>'suspend'])->assertNotFound();
        $this->actingAs($staff)->get(Ref::url('admin.administrators.show',$staff))->assertForbidden();
        $this->assertSame('active',$staff->fresh()->status);
    }
    public function test_administrator_tables_are_scoped_paginated_and_do_not_expose_internal_fields():void
    {
        [$root,$staff]=$this->invite();
        $query=['draw'=>1,'start'=>0,'length'=>1,'search'=>['value'=>'STAFF@example.test'],'order'=>[['column'=>0,'dir'=>'asc']]];
        $headers=['X-Requested-With'=>'XMLHttpRequest','Accept'=>'application/json'];
        $response=$this->get(route('admin.administrators.index',$query),$headers)->assertOk()->assertJsonPath('recordsFiltered',1)->assertJsonCount(1,'data');
        $this->assertArrayNotHasKey('id',$response->json('data.0'));
        $this->assertArrayNotHasKey('password',$response->json('data.0'));
        $query['search']['value']='';$query['kind']='administrator.created';
        $url=Ref::url('admin.administrators.show',$staff).'?'.http_build_query($query);
        $response=$this->get($url,$headers)->assertOk()->assertJsonPath('recordsFiltered',1)->assertJsonPath('data.0.action','Akun dibuat');
        $this->assertArrayNotHasKey('subject_id',$response->json('data.0'));
        $this->actingAs($this->actor('operational_admin'))->get($url,$headers)->assertForbidden();
    }
}
