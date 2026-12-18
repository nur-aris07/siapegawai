<?php
namespace App\Services;
final class WhatsAppLinkService
{
    public function normalize(mixed $raw,bool $indonesiaOnly=false):?string {
        if(!is_string($raw)||strlen($raw)>32||preg_match('/[^0-9+() -]/D',$raw))return null;
        $raw=trim($raw);if(!preg_match('/^\+?(?:[0-9]+|\([0-9]+\))(?:[ -]?(?:[0-9]+|\([0-9]+\)))*$/D',$raw))return null;
        $number=str_replace(['+','(',')',' ','-'],'',$raw);
        if(str_starts_with($number,'0')){
            if(str_starts_with($raw,'+')||!preg_match('/^08[0-9]{7,12}$/D',$number))return null;
            $number='62'.substr($number,1);
        }
        if(!preg_match('/^[1-9][0-9]{8,14}$/D',$number))return null;
        if(($indonesiaOnly||str_starts_with($number,'62'))&&!preg_match('/^628[0-9]{7,12}$/D',$number))return null;
        return $number;
    }
    private function officialRaw():mixed {
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('site_settings')) {
                $row=\Illuminate\Support\Facades\DB::table('site_settings')->where('key','official_whatsapp_number')->first();
                if($row!==null)return $row->value;
            }
        } catch (\Throwable) { /* Existing legacy configuration remains available if settings are unavailable. */ }
        return config('siapegawai.whatsapp_number');
    }
    public function officialNumber():?string{return $this->normalize($this->officialRaw());}
    private function build(?string $number,string $message):?string{return $number?'https://wa.me/'.$number.'?text='.rawurlencode($message):null;}
    public function officialUrl(string $message):?string{return $this->build($this->officialNumber(),$message);}
    public function supportUrl(string $context='general',?string $reference=null,bool $legacy=false):?string {
        if(config('pilot.mode')||(!$legacy&&!config('support.whatsapp_enabled')))return null;
        $message=match($context){'account'=>'Halo Siapegawai, saya membutuhkan bantuan terkait akses akun.', default=>'Halo Siapegawai, saya ingin bertanya mengenai layanan bantuan.'};
        if(!in_array($context,['general','account'],true)||$reference!==null)return null;
        return $this->officialUrl($message);
    }
    public function registrationUrl(string $reference):?string {
        if(config('pilot.mode'))return null;
        return $this->officialUrl('Halo admin Siapegawai, saya ingin menanyakan status aktivasi dengan kode referensi '.$reference.'.');
    }
    public function participantUrl(\App\Models\User $actor,\App\Models\User $participant):?string {
        if(!config('support.whatsapp_enabled')||config('pilot.mode')||$actor->role!=='superadmin'||$actor->status!=='active'||$participant->role!=='participant')return null;
        return $this->build($this->normalize($participant->whatsapp_number,true),'Halo, kami dari tim bantuan Siapegawai.');
    }
    public function readiness():string {
        $raw=$this->officialRaw();if($raw===null||$raw==='')return 'Belum dikonfigurasi';
        if(!$this->officialNumber())return 'Format tidak valid';
        return config('support.whatsapp_enabled')&&!config('pilot.mode')?'Tautan tersedia':'Format valid (belum diaktifkan)';
    }
}
