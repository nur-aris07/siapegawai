<?php

namespace App\Services;

use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/** Public policy source registry. No administrator write surface or runtime file-path input. */
final class PublicPolicyService
{
    public function __construct(private ?string $directory = null) {}

    private function directory(): string { return $this->directory ?? resource_path('policies'); }

    private function registry(string $kind): array
    {
        if (!in_array($kind, ['privacy','terms'], true)) return [];
        try {
            $raw = @file_get_contents($this->directory().'/manifest.json');
            $data = json_decode($raw ?: '', true, 32, JSON_THROW_ON_ERROR);
            $registry = $data['documents'][$kind] ?? [];
            return is_array($registry) ? $registry : [];
        } catch (\Throwable) { return []; }
    }

    public function document(string $kind, mixed $version = null): ?array
    {
        $registry = $this->registry($kind);
        $current = $registry['current'] ?? null;
        $version ??= $current;
        if (!is_string($version) || !preg_match('/^[a-zA-Z0-9][a-zA-Z0-9._-]{0,63}$/D',$version)) return null;
        $entry = $registry['versions'][$version] ?? null;
        if (!is_array($entry)) return null;
        $status = $entry['status'] ?? null;
        $digest = $entry['sha256'] ?? null;
        if (!is_string($digest) || !preg_match('/^[a-f0-9]{64}$/D',$digest)) return null;
        if ($status === 'draft') {
            if ($version !== $current || ($entry['effective_at'] ?? null) !== null) return null;
        } elseif (in_array($status,['effective','superseded'],true)) {
            // Approved version identifiers are content-addressed; changing bytes requires a new version.
            if (!str_ends_with($version,'-'.substr($digest,0,24))) return null;
            if (($status === 'effective') !== ($version === $current)) return null;
            $date = $entry['effective_at'] ?? null;
            if (!is_string($date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D',$date)) return null;
            [$y,$m,$d] = array_map('intval',explode('-',$date));
            if (!checkdate($m,$d,$y) || $date > now('Asia/Jakarta')->toDateString()) return null;
        } else return null;
        $bytes = @file_get_contents($this->directory().'/'.$kind.'/'.$version.'.json');
        if (!is_string($bytes) || strlen($bytes)>100000 || !hash_equals($digest,hash('sha256',$bytes))) return null;
        try { $content = json_decode($bytes,true,32,JSON_THROW_ON_ERROR); } catch (\Throwable) { return null; }
        if (!is_array($content) || !is_string($content['title'] ?? null) || !is_array($content['sections'] ?? null) || !$content['sections']) return null;
        foreach ($content['sections'] as $section) {
            if (!is_array($section) || !is_string($section['heading'] ?? null) || !is_array($section['paragraphs'] ?? null) || !$section['paragraphs']) return null;
            foreach ($section['paragraphs'] as $paragraph) if (!is_string($paragraph)) return null;
        }
        return ['version'=>$version,'status'=>$status,'effective_at'=>$entry['effective_at'] ?? null,'sha256'=>$digest,'title'=>$content['title'],'sections'=>array_values($content['sections'])];
    }

    public function history(string $kind): array
    {
        $versions = $this->registry($kind)['versions'] ?? [];
        if (!is_array($versions)) return [];
        $history = [];
        foreach (array_keys($versions) as $version) {
            $document = $this->document($kind,$version);
            if ($document && $document['status']==='superseded') $history[]=$document;
        }
        return $history;
    }

    /** The approval pin is separate from the manifest and approval switches. */
    public function approvalDigest(array $privacy, array $terms): string
    {
        return hash('sha256',json_encode([$privacy['version'],$privacy['sha256'],$privacy['effective_at'],$terms['version'],$terms['sha256'],$terms['effective_at']],JSON_THROW_ON_ERROR));
    }

    public function currentPair(): ?array
    {
        $privacy=$this->document('privacy'); $terms=$this->document('terms');
        if (!$privacy || !$terms || $privacy['status']!=='effective' || $terms['status']!=='effective'
            || config('siapegawai.privacy_approved')!==true || config('siapegawai.terms_approved')!==true
            || config('siapegawai.privacy_version')!==$privacy['version'] || config('siapegawai.terms_version')!==$terms['version']) return null;
        $pin=config('siapegawai.policy_approval_digest');
        if (!is_string($pin) || !hash_equals($this->approvalDigest($privacy,$terms),$pin)) return null;
        return ['privacy'=>$privacy,'terms'=>$terms];
    }

    public function ready(): bool
    {
        if (config('pilot.mode') || !$this->currentPair()) return false;
        try { return Schema::hasColumns('consent_records',['policy_version','terms_version','agreed_at','source']); }
        catch (\Throwable) { return false; }
    }

    public function binding(array $pair): string
    {
        return hash_hmac('sha256',$this->approvalDigest($pair['privacy'],$pair['terms']),(string)config('app.key'));
    }

    /** Records terms acceptance and the privacy notice version presented, not blanket processing consent. */
    public function validatedVersions(mixed $binding): array
    {
        $pair=$this->currentPair();
        if (!$pair || !$this->ready() || !is_string($binding) || !hash_equals($this->binding($pair),$binding)) {
            throw ValidationException::withMessages(['consent'=>'Dokumen kebijakan tidak tersedia atau telah berubah. Muat ulang halaman dan baca kembali sebelum menyetujui Syarat Layanan.']);
        }
        return ['policy_version'=>$pair['privacy']['version'],'terms_version'=>$pair['terms']['version']];
    }
}
