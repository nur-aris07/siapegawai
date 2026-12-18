<?php
namespace Tests\Feature;

use App\Models\ConsentRecord;
use App\Models\User;
use App\Services\PublicPolicyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;
use Tests\Support\UsesPublicPolicyFixture;

final class SiapegawaiPublicPolicyTest extends TestCase
{
    use RefreshDatabase, UsesPublicPolicyFixture;

    public function test_draft_information_and_wa_activation_are_truthful(): void
    {
        config(['siapegawai.whatsapp_number'=>'12025550123','support.whatsapp_enabled'=>false,'siapegawai.registration_enabled'=>true,'siapegawai.privacy_approved'=>true,'siapegawai.terms_approved'=>true]);
        $this->get('/')->assertOk()->assertSee(route('page.tentang'))->assertSee(route('page.kontak').'#faq')->assertDontSee('https://wa.me/',false);
        $this->get('/tentang')->assertOk()->assertSee('tidak menjamin kelulusan');
        $this->get('/kontak')->assertOk()->assertSee('data-public-faq',false)->assertDontSee('https://wa.me/',false);
        $this->get('/privasi')->assertOk()->assertSee('Belum disahkan')->assertSee('belum berlaku');
        $this->get('/syarat-layanan')->assertOk()->assertSee('aktif otomatis')->assertDontSee('Akses akun diberikan setelah konfirmasi manual');
        $this->get('/daftar')->assertOk()->assertSee('Registrasi belum dibuka');
        $this->assertFalse(app(PublicPolicyService::class)->ready());
        config(['support.whatsapp_enabled'=>true]);$this->get('/kontak')->assertOk()->assertSee('https://wa.me/',false);
    }

    public function test_public_identity_and_learning_modes_match_owner_content(): void
    {
        $this->get('/')->assertOk()->assertSee('Belajar lebih terarah,')->assertSee('persiapan lebih')->assertSee('Siap Jadi Pegawai')->assertSee('Quick Quiz (Quiz Kilat)')->assertSee('Tryout CAT')->assertSee('Kelas masih dalam tahap persiapan materi.');
        $this->get('/tentang')->assertOk()->assertSee('Siap Jadi Pegawai')->assertSee('termasuk kamu yang baru mulai belajar')->assertSee('Quick Quiz (Quiz Kilat)')->assertSee('Tryout CAT')->assertSee('pengendalian kualitas internal')->assertSee('tidak menjamin kelulusan');
        $this->get('/kontak')->assertOk()->assertSee('public-contact-safety',false)->assertSee('public-faq-chevron',false)->assertSee('Apa perbedaan Quick Quiz dan Tryout CAT?')->assertSee('Kelas masih dalam tahap persiapan materi.');
        $this->get('/privasi')->assertOk()->assertSee('public-policy-toc',false)->assertSee('Belum disahkan');
        $this->get('/syarat-layanan')->assertOk()->assertSee('public-policy-toc',false)->assertSee('Belum disahkan');
    }

    public function test_approved_pair_history_escape_and_version_allowlist(): void
    {
        $this->approvedPolicies();$service=app(PublicPolicyService::class);
        $this->assertTrue($service->ready());
        $history=$service->history('privacy');$this->assertCount(1,$history);
        $this->get('/privasi?version='.$history[0]['version'])->assertOk()->assertSee('Versi terdahulu')->assertSee('&lt;script&gt;never execute&lt;/script&gt;',false)->assertDontSee('<script>never execute</script>',false);
        foreach (['../terms','not-present','draft-v1'] as $bad) $this->get('/privasi?version='.rawurlencode($bad))->assertNotFound();
        $this->get('/privasi?version[]=x')->assertNotFound();
        config(['siapegawai.policy_approval_digest'=>str_repeat('0',64)]);$this->assertFalse($service->ready());
    }

    public function test_public_registration_requires_current_binding_and_separate_terms_acceptance(): void
    {
        $this->approvedPolicies();config(['siapegawai.registration_enabled'=>true]);
        $this->get('/daftar')->assertOk()->assertSee('data-policy-notice',false)->assertSee('Saya menerima')->assertSee('policy_binding',false);
        $input=['name'=>'QA User','email'=>'policy@example.test','whatsapp_number'=>'081234567890','password'=>'PasswordRahasia1234','password_confirmation'=>'PasswordRahasia1234','consent'=>'1'];
        $this->from('/daftar')->post('/daftar',$input)->assertSessionHasErrors('consent');
        $this->from('/daftar')->post('/daftar',$input+['policy_binding'=>str_repeat('a',64)])->assertSessionHasErrors('consent');
        $this->assertDatabaseCount('users',0);$this->assertDatabaseCount('consent_records',0);$this->assertGuest();
        $this->post('/daftar',$input+['policy_binding'=>$this->policyBinding()])->assertStatus(303);
        $this->assertDatabaseHas('consent_records',['policy_version'=>config('siapegawai.privacy_version'),'terms_version'=>config('siapegawai.terms_version'),'source'=>'web_registration']);
    }

    public function test_legacy_records_keep_unknown_terms_and_existing_accounts_are_not_reconsented(): void
    {
        $user=User::factory()->create(['role'=>'participant','status'=>'active']);
        $record=ConsentRecord::create(['user_id'=>$user->id,'policy_version'=>'legacy','source'=>'web_registration','agreed_at'=>now()]);
        $this->assertNull($record->fresh()->terms_version);
        $this->actingAs($user)->get('/dashboard')->assertOk();
        $this->assertSame('legacy',$record->fresh()->policy_version);$this->assertNull($record->fresh()->terms_version);$this->assertDatabaseCount('consent_records',1);
    }

    public function test_admin_read_only_policy_readiness_and_role_boundary(): void
    {
        $admin=User::factory()->create(['role'=>'superadmin','status'=>'active']);
        $this->actingAs($admin)->get('/admin/website')->assertOk()->assertSee('data-public-policy-readiness',false)->assertSee('Belum disahkan');
        $this->actingAs(User::factory()->create(['role'=>'operational_admin','status'=>'active']))->get('/admin/website')->assertForbidden();
    }

    private function contentInput(string $area,array $rows):array
    {
        $service=app(\App\Services\PublicContentService::class);
        return ['area'=>$area,'version'=>$service->version($area,$service->raw($area)),'confirmed'=>'1','rows'=>$rows];
    }
    private function contentRow(string $heading,string $body,int $position=1,string $visible='1'):array
    {
        return ['heading'=>$heading,'body'=>$body,'position'=>$position,'visible'=>$visible];
    }
    public function test_public_content_editor_updates_orders_hides_and_removes_faq_without_source_changes():void
    {
        $admin=User::factory()->create(['role'=>'superadmin','status'=>'active']);
        $this->actingAs($admin)->get('/admin/konten-publik')->assertOk()->assertSee('Apa perbedaan Quick Quiz dan Tryout CAT?')->assertSee('data-public-content-editor',false);
        $payload=$this->contentInput('faq',[$this->contentRow('Pertanyaan QA kedua','Jawaban kedua',2),$this->contentRow('Pertanyaan QA pertama','Jawaban pertama',1),$this->contentRow('FAQ QA tersembunyi','Tidak tampil',3,'0')]);
        $this->put('/admin/konten-publik',$payload)->assertRedirect(route('admin.public-content.index',['area'=>'faq']));
        $this->get('/kontak')->assertOk()->assertSeeInOrder(['Pertanyaan QA pertama','Jawaban pertama','Pertanyaan QA kedua','Jawaban kedua'])->assertDontSee('FAQ QA tersembunyi');
        $this->get('/admin/konten-publik')->assertOk()->assertSee('FAQ QA tersembunyi');
        $this->put('/admin/konten-publik',$payload)->assertStatus(409);
        $this->assertDatabaseHas('audit_logs',['action'=>'public_content.updated','actor_id'=>$admin->id]);
        $this->put('/admin/konten-publik',$this->contentInput('faq',[$this->contentRow('Pertanyaan QA pertama','Jawaban pertama')+['remove'=>'1']]))->assertRedirect();
        $this->get('/kontak')->assertOk()->assertDontSee('Pertanyaan QA pertama')->assertSee('Belum ada pertanyaan umum');
    }
    public function test_content_editor_denies_unauthorized_and_unsafe_payloads():void
    {
        $operator=User::factory()->create(['role'=>'operational_admin','status'=>'active']);
        $payload=$this->contentInput('faq',[$this->contentRow('Pertanyaan QA','Jawaban QA')]);
        $this->actingAs($operator)->get('/admin/konten-publik')->assertForbidden();
        $this->put('/admin/konten-publik',$payload)->assertForbidden();
        $this->actingAs(User::factory()->create(['role'=>'superadmin','status'=>'active']));
        $this->from('/admin/konten-publik')->put('/admin/konten-publik',array_replace($payload,['rows'=>[$this->contentRow('XSS','<script>alert(1)</script>')]]))->assertSessionHasErrors('rows');
        $this->from('/admin/konten-publik')->put('/admin/konten-publik',$payload+['privacy_approved'=>true])->assertSessionHasErrors('rows');
        $this->assertDatabaseMissing('site_settings',['key'=>'public_content_faq']);
    }
    public function test_editable_about_and_contact_copy_render_from_existing_settings():void
    {
        $this->actingAs(User::factory()->create(['role'=>'superadmin','status'=>'active']));
        $this->put('/admin/konten-publik',$this->contentInput('about',[$this->contentRow('Tentang QA','Informasi QA terbarui')]))->assertRedirect();
        $this->get('/tentang')->assertOk()->assertSee('Informasi QA terbarui');
        $this->put('/admin/konten-publik',$this->contentInput('contact',[$this->contentRow('Kontak QA',"Pengantar QA\nBantuan QA")]))->assertRedirect();
        $this->get('/kontak')->assertOk()->assertSee('Kontak QA')->assertSee('Pengantar QA')->assertSee('Bantuan QA');
    }
    public function test_dynamic_legal_drafts_do_not_change_source_approval_or_approved_documents():void
    {
        $this->actingAs(User::factory()->create(['role'=>'superadmin','status'=>'active']));
        $policy=app(PublicPolicyService::class);$original=$policy->document('privacy');
        $this->put('/admin/konten-publik',$this->contentInput('privacy',[$this->contentRow('Draf QA','Isi draf QA baru')]))->assertRedirect();
        $this->get('/privasi')->assertOk()->assertSee('Isi draf QA baru')->assertSee('Belum disahkan')->assertDontSee('draft-edit-');
        $display=app(\App\Services\PublicContentService::class)->draftDocument('privacy',$original);$this->assertStringStartsWith('draft-edit-',$display['version']);$this->get('/privasi?version='.$display['version'])->assertOk()->assertSee('Isi draf QA baru');
        $this->assertSame($original,$policy->document('privacy'));$this->assertFalse($policy->ready());
        $this->put('/admin/konten-publik',$this->contentInput('terms',[$this->contentRow('Draf syarat QA','Isi syarat QA')]))->assertRedirect();
        $this->get('/syarat-layanan')->assertOk()->assertSee('Isi syarat QA')->assertSee('Belum disahkan');
        $this->approvedPolicies();$approved=app(PublicPolicyService::class);$this->assertTrue($approved->ready());
        $this->get('/privasi')->assertOk()->assertDontSee('Isi draf QA baru')->assertDontSee('draft-edit-');
        $this->get('/syarat-layanan')->assertOk()->assertDontSee('Isi syarat QA');
        $this->get('/admin/konten-publik?area=privacy')->assertOk()->assertDontSee('data-public-content-editor',false);
        $this->put('/admin/konten-publik',$this->contentInput('privacy',[$this->contentRow('Terlarang','Tidak boleh diubah')]))->assertStatus(409);
        $this->assertTrue($approved->ready());
    }
    public function test_policy_content_saves_directly_without_legal_approval_or_publication_step():void
    {
        config(['siapegawai.registration_enabled'=>true]);
        $this->actingAs(User::factory()->create(['role'=>'superadmin','status'=>'active']));
        $policy=app(PublicPolicyService::class);$content=app(\App\Services\PublicContentService::class);
        foreach(['privacy'=>'/privasi','terms'=>'/syarat-layanan'] as $kind=>$url){
            $source=$policy->document($kind);
            $this->get('/admin/konten-publik?area='.$kind)->assertOk()->assertSee('Simpan konten')->assertSee('Langsung ditampilkan setelah disimpan.')->assertDontSee('Simpan draf')->assertDontSee('Draf kebijakan privasi')->assertDontSee('Draf syarat layanan');
            $first=$this->contentInput($kind,[$this->contentRow('Informasi QA','Isi publik pertama QA')]);
            $this->put('/admin/konten-publik',$first)->assertRedirect()->assertSessionHas('success','Konten tersimpan dan langsung ditampilkan. Pengesahan legal tetap terpisah.');
            $this->get($url)->assertOk()->assertSee('Isi publik pertama QA')->assertSee('Belum disahkan')->assertDontSee('draft-edit-');
            $revision=$content->draftDocument($kind,$source)['version'];
            $this->put('/admin/konten-publik',$this->contentInput($kind,[$this->contentRow('Informasi QA','Isi publik kedua QA')]))->assertRedirect();
            $this->get($url)->assertOk()->assertSee('Isi publik kedua QA')->assertDontSee('Isi publik pertama QA')->assertSee('belum berlaku sebagai kebijakan resmi');
            $this->assertNotSame($revision,$content->draftDocument($kind,$source)['version']);
            $this->assertSame($source,$policy->document($kind));
            $this->put('/admin/konten-publik',$first)->assertStatus(409);
        }
        $this->assertFalse($policy->ready());$this->assertDatabaseCount('consent_records',0);
        $this->get('/admin/website')->assertOk()->assertSee('Belum disahkan')->assertDontSee('draft-edit-');
        $this->app['auth']->guard()->logout();
        $this->get('/privasi')->assertOk()->assertSee('Isi publik kedua QA');
        $this->get('/syarat-layanan')->assertOk()->assertSee('Isi publik kedua QA');
        $this->get('/daftar')->assertOk()->assertSee('Registrasi belum dibuka')->assertDontSee('name="policy_binding"',false);
    }
    public function test_contact_media_whitelist_is_shared_and_empty_values_hide_channels():void
    {
        config(['siapegawai.whatsapp_number'=>'12025550123','support.whatsapp_enabled'=>true]);
        $admin=User::factory()->create(['role'=>'superadmin','status'=>'active']);$this->actingAs($admin);
        $settings=app(\App\Services\PublicSiteSettings::class);$settings->clearCache();
        $payload=array_replace($settings->all(),['version'=>$settings->version($settings->all()),'confirmed'=>'1','official_whatsapp_number'=>'081234567890','support_email'=>'help@example.org','social_instagram'=>'https://www.instagram.com/example/','social_youtube'=>'https://www.youtube.com/@example','social_tiktok'=>'https://www.tiktok.com/@example']);
        $this->put('/admin/website',$payload)->assertRedirect();
        $this->assertDatabaseHas('site_settings',['key'=>'official_whatsapp_number','value'=>'6281234567890']);
        foreach(['/','/tentang','/kontak'] as $path)$this->get($path)->assertOk()->assertSee('mailto:help@example.org',false)->assertSee('https://wa.me/6281234567890',false)->assertSee('aria-label="Instagram resmi Siapegawai"',false)->assertSee('aria-label="YouTube resmi Siapegawai"',false)->assertSee('aria-label="TikTok resmi Siapegawai"',false);
        config(['support.whatsapp_enabled'=>false]);$this->get('/kontak')->assertDontSee('https://wa.me/',false);
        $blank=array_replace($settings->all(),['version'=>$settings->version($settings->all()),'confirmed'=>'1','official_whatsapp_number'=>'','support_email'=>'','social_instagram'=>'','social_youtube'=>'','social_tiktok'=>'']);
        $this->put('/admin/website',$blank)->assertRedirect();config(['support.whatsapp_enabled'=>true]);
        foreach(['/','/tentang','/kontak'] as $path)$this->get($path)->assertOk()->assertDontSee('mailto:help@example.org',false)->assertDontSee('https://wa.me/',false)->assertDontSee('class="public-footer-social"',false);
        $this->assertNull(app(\App\Services\WhatsAppLinkService::class)->officialNumber());
    }
    public function test_invalid_official_whatsapp_is_rejected_and_fallback_does_not_override_explicit_empty():void
    {
        config(['siapegawai.whatsapp_number'=>'12025550123','support.whatsapp_enabled'=>true]);
        $this->actingAs(User::factory()->create(['role'=>'superadmin','status'=>'active']));
        $settings=app(\App\Services\PublicSiteSettings::class);$settings->clearCache();
        $payload=array_replace($settings->all(),['version'=>$settings->version($settings->all()),'confirmed'=>'1','official_whatsapp_number'=>'https://evil.example.org']);
        $this->from('/admin/website')->put('/admin/website',$payload)->assertSessionHasErrors('official_whatsapp_number');
        $this->assertSame('12025550123',app(\App\Services\WhatsAppLinkService::class)->officialNumber());
    }
    private function channelInput(array $values=[],array $visibility=[]):array
    {
        $settings=app(\App\Services\PublicSiteSettings::class);$snapshot=$settings->channelSnapshot();$channels=[];
        foreach($snapshot['values'] as $key=>$value)$channels[$key]=['value'=>$values[$key]??$value,'visible'=>($visibility[$key]??$snapshot['visibility'][$key])?'1':'0'];
        return $this->contentInput('contact',[$this->contentRow('Kontak QA',"Pengantar QA\nBantuan QA")])+['channels_version'=>$settings->channelVersion($snapshot),'channels'=>$channels];
    }
    public function test_contact_workbench_saves_shared_values_and_visibility_atomically():void
    {
        config(['support.whatsapp_enabled'=>true,'siapegawai.whatsapp_number'=>'12025550123']);
        $admin=User::factory()->create(['role'=>'superadmin','status'=>'active']);$this->actingAs($admin);
        $this->get('/admin/konten-publik?area=contact')->assertOk()->assertSee('Kontak & media publik')->assertSee('data-pc-channel',false)->assertSee('channels_version');
        $payload=$this->channelInput(['support_email'=>'help@example.org','social_instagram'=>'https://www.instagram.com/example/'],['official_whatsapp_number'=>false]);
        $this->put('/admin/konten-publik',$payload)->assertRedirect(route('admin.public-content.index',['area'=>'contact']));
        $this->assertDatabaseHas('site_settings',['key'=>'support_email','value'=>'help@example.org']);
        $this->assertDatabaseHas('audit_logs',['action'=>'public_channels.visibility_updated','actor_id'=>$admin->id]);
        $this->assertNotNull(app(\App\Services\WhatsAppLinkService::class)->supportUrl());
        foreach(['/','/tentang','/kontak'] as $path)$this->get($path)->assertOk()->assertSee('mailto:help@example.org',false)->assertSee('aria-label="Instagram resmi Siapegawai"',false)->assertDontSee('https://wa.me/',false);
        $this->get('/kontak')->assertSee('Pengantar QA');
        $this->put('/admin/konten-publik',$payload)->assertStatus(409);
        $hidden=$this->channelInput([],['support_email'=>false,'social_instagram'=>false]);
        $this->put('/admin/konten-publik',$hidden)->assertRedirect();
        $this->assertDatabaseHas('site_settings',['key'=>'support_email','value'=>'help@example.org']);
        foreach(['/','/tentang','/kontak'] as $path)$this->get($path)->assertOk()->assertDontSee('mailto:help@example.org',false)->assertDontSee('class="public-footer-social"',false);
        $this->put('/admin/konten-publik',$this->channelInput([],['support_email'=>true,'social_instagram'=>true]))->assertRedirect();
        $this->get('/kontak')->assertSee('mailto:help@example.org',false);
    }
    public function test_contact_workbench_rejects_invalid_unconfirmed_and_stale_channel_changes():void
    {
        $this->actingAs(User::factory()->create(['role'=>'superadmin','status'=>'active']));
        $payload=$this->channelInput(['support_email'=>'help@example.org']);
        $bad=$payload;$bad['channels']['social_instagram']['value']='https://evil.example.org/';
        $this->from('/admin/konten-publik?area=contact')->put('/admin/konten-publik',$bad)->assertSessionHasErrors('channels.social_instagram.value');
        $this->from('/admin/konten-publik?area=contact')->put('/admin/konten-publik',array_replace($payload,['confirmed'=>'0']))->assertSessionHasErrors('confirmed');
        $this->assertDatabaseMissing('site_settings',['key'=>'public_content_contact']);
        $this->assertDatabaseMissing('site_settings',['key'=>'support_email']);
        $settings=app(\App\Services\PublicSiteSettings::class);$settings->clearCache();
        $values=$settings->all();$this->put('/admin/website',array_replace($values,['support_email'=>'other@example.org','version'=>$settings->version($values),'confirmed'=>'1']))->assertRedirect();
        $this->put('/admin/konten-publik',$payload)->assertStatus(409);
        $this->assertDatabaseHas('site_settings',['key'=>'support_email','value'=>'other@example.org']);
        $this->assertDatabaseMissing('site_settings',['key'=>'public_content_contact']);
        $this->from('/admin/konten-publik')->put('/admin/konten-publik',$this->contentInput('faq',[$this->contentRow('QA','QA')])+['channels'=>$payload['channels'],'channels_version'=>$payload['channels_version']])->assertSessionHasErrors('rows');
    }
    public function test_context_workbench_preserves_shell_and_save_actions():void
    {
        $this->actingAs(User::factory()->create(['role'=>'superadmin','status'=>'active']));
        foreach(['faq','about','contact','privacy','terms'] as $area){
            $page=$this->get('/admin/konten-publik?area='.$area)->assertOk()->assertSee('class="f5-context-tabs"',false)->assertSee('Kelola informasi publik secara terpusat.')->assertSee('data-pc-preview-dialog',false)->assertSee('data-pc-delete-dialog',false)->assertDontSee('Kelola kontak &amp; media publik',false)->assertDontSee('Hapus bagian saat disimpan');
            if(in_array($area,['about','privacy','terms']))$page->assertSee('class="pc-doc-grid"',false)->assertSee('Pratinjau langsung')->assertSee('Lihat halaman live');
            if($area==='faq')$page->assertSee('data-pc-filter',false)->assertSee('data-pc-search',false)->assertSee('+ Tambah pertanyaan');
            if($area==='contact')$page->assertSee('class="pc-channel-grid"',false)->assertSee('Pratinjau Footer & Kontak');
        }
    }
    public function test_blank_channel_visibility_is_normalized_without_changing_legacy_activation():void
    {
        $this->actingAs(User::factory()->create(['role'=>'superadmin','status'=>'active']));
        $payload=$this->channelInput(['support_email'=>''],['support_email'=>true]);
        $this->put('/admin/konten-publik',$payload)->assertRedirect();
        $this->assertFalse(app(\App\Services\PublicSiteSettings::class)->channelVisibility()['support_email']);
        $this->get('/admin/konten-publik?area=contact')->assertOk()->assertSee('pc-intro-preview-title',false);
    }
}
