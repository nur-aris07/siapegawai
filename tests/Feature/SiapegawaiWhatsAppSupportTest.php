<?php
namespace Tests\Feature;
use App\Services\WhatsAppLinkService;
use App\Models\User;
use Tests\TestCase;
final class SiapegawaiWhatsAppSupportTest extends TestCase {
    public function test_normalization_fixed_host_and_context_gates():void {
        $wa=app(WhatsAppLinkService::class);
        foreach(['081234567890','+62 812-3456-7890','6281234567890','(0812) 3456-7890'] as $number)$this->assertSame('6281234567890',$wa->normalize($number));
        foreach(['https://wa.me/6281234567890','abc6281234567890','+62081234567890','++6281234567890','081234567890x1','081234567890/','6281234567890%20','０８１２３４５６７８９０','+01234567890','123',[],null] as $number)$this->assertNull($wa->normalize($number));
        config(['siapegawai.whatsapp_number'=>'081234567890','support.whatsapp_enabled'=>false]);$this->assertNull($wa->supportUrl());$this->assertNotNull($wa->supportUrl('general',null,true));
        config(['support.whatsapp_enabled'=>true]);$url=$wa->supportUrl();$this->assertSame('wa.me',parse_url($url,PHP_URL_HOST));$this->assertSame('https',parse_url($url,PHP_URL_SCHEME));$this->assertStringContainsString('%20',$url);parse_str(parse_url($url,PHP_URL_QUERY),$query);$this->assertSame('Halo Siapegawai, saya ingin bertanya mengenai layanan bantuan.',$query['text']);
        $this->assertNull($wa->supportUrl('feedback','malicious'));config(['pilot.mode'=>true]);$this->assertNull($wa->supportUrl());$this->assertNull($wa->registrationUrl('LEGACY-123'));
    }
    public function test_participant_contact_requires_superadmin_and_valid_number():void {
        config(['support.whatsapp_enabled'=>true]);$wa=app(WhatsAppLinkService::class);$p=(new User)->forceFill(['role'=>'participant','whatsapp_number'=>'081234567890']);$a=(new User)->forceFill(['role'=>'operational_admin','status'=>'active']);
        $this->assertNull($wa->participantUrl($a,$p));$a->role='superadmin';$this->assertStringStartsWith('https://wa.me/6281234567890?text=',$wa->participantUrl($a,$p));$p->whatsapp_number='invalid';$this->assertNull($wa->participantUrl($a,$p));
    }
}
