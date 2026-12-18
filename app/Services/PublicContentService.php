<?php
namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Bounded public copy in the existing settings table. Never an approval or feature-flag store. */
final class PublicContentService
{
    public const AREAS=['faq'=>'Pertanyaan umum','about'=>'Tentang Siapegawai','contact'=>'Kontak & media publik','privacy'=>'Kebijakan privasi','terms'=>'Syarat layanan'];
    public const MAX_ROWS=30;
    public const MAX_BYTES=48000;

    public function isLegal(string $area):bool { return in_array($area,['privacy','terms'],true); }
    public function key(string $area):string { abort_unless(isset(self::AREAS[$area]),404); return 'public_content_'.$area; }
    public function source(string $area):?array
    {
        if (!$this->isLegal($area)) return null;
        return app(PublicPolicyService::class)->document($area);
    }
    public function editable(string $area):bool
    {
        return !$this->isLegal($area) || ($this->source($area)['status'] ?? null)==='draft';
    }
    public function defaults(string $area):array
    {
        $this->key($area);
        if ($this->isLegal($area)) {
            $doc=$this->source($area);
            return array_map(fn($s)=>['heading'=>$s['heading'],'paragraphs'=>$s['paragraphs'],'visible'=>true],$doc['sections'] ?? []);
        }
        $defaults=json_decode(file_get_contents(resource_path('public-content/defaults.json')),true,32,JSON_THROW_ON_ERROR);
        return $defaults[$area];
    }
    public function raw(string $area):?string
    {
        if (!Schema::hasTable('site_settings')) return null;
        $value=DB::table('site_settings')->where('key',$this->key($area))->value('value');
        return is_string($value)?$value:null;
    }
    public function textSafe(mixed $value,int $max):bool
    {
        return is_string($value) && mb_check_encoding($value,'UTF-8') && trim($value)!=='' && mb_strlen($value)<=$max
            && preg_match('/[<>\x00-\x1f\x7f]/u',$value)===0;
    }
    public function validRows(string $area,mixed $rows):bool
    {
        if (!is_array($rows)||!array_is_list($rows)||count($rows)>self::MAX_ROWS) return false;
        if ($area!=='faq'&&!$rows) return false;
        if ($area==='contact'&&count($rows)!==1) return false;
        foreach ($rows as $row) {
            if (!is_array($row)||count($row)!==3||!$this->textSafe($row['heading']??null,180)||!is_bool($row['visible']??null)
                ||!is_array($row['paragraphs']??null)||!array_is_list($row['paragraphs'])||!$row['paragraphs']||count($row['paragraphs'])>12) return false;
            if ($area!=='faq'&&!$row['visible']) return false;
            if ($area==='contact'&&count($row['paragraphs'])!==2) return false;
            foreach($row['paragraphs'] as $p) if(!$this->textSafe($p,4000))return false;
        }
        return strlen(json_encode($rows,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR))<=self::MAX_BYTES;
    }
    public function encode(string $area,array $rows):string
    {
        return json_encode(['source'=>$this->source($area)['sha256']??null,'rows'=>$rows],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
    }
    private function stored(string $area,?string $raw):?array
    {
        if ($raw===null||strlen($raw)>self::MAX_BYTES+256||!$this->editable($area)) return null;
        try {
            $value=json_decode($raw,true,32,JSON_THROW_ON_ERROR);
            if (!is_array($value)||count($value)!==2||!array_key_exists('source',$value)||($value['source']!==($this->source($area)['sha256']??null))||!$this->validRows($area,$value['rows']??null))return null;
            return $value['rows'];
        } catch (\Throwable) { return null; }
    }
    public function rowsFromRaw(string $area,?string $raw):array
    {
        return $this->stored($area,$raw) ?? $this->defaults($area);
    }
    public function rows(string $area):array
    {
        try { return $this->rowsFromRaw($area,$this->raw($area)); } catch (\Throwable) { return $this->defaults($area); }
    }
    public function version(string $area,?string $raw):string
    {
        return hash('sha256',json_encode([$area,$raw,$this->defaults($area),$this->source($area)['sha256']??null],JSON_THROW_ON_ERROR));
    }
    /** Runtime drafts are a distinct, content-addressed presentation, never a source approval candidate. */
    public function draftDocument(string $kind,array $document):array
    {
        if ($document['status']!=='draft')return $document;
        try { $rows=$this->stored($kind,$this->raw($kind)); } catch (\Throwable) { return $document; }
        if ($rows===null)return $document;
        $sections=array_map(fn($r)=>['heading'=>$r['heading'],'paragraphs'=>$r['paragraphs']],$rows);
        $digest=hash('sha256',json_encode(['title'=>$document['title'],'sections'=>$sections],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR));
        return array_replace($document,['version'=>'draft-edit-'.substr($digest,0,24),'sha256'=>$digest,'sections'=>$sections]);
    }
}
