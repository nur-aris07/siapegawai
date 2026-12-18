@extends('layouts.admin')
@section('title','Konten Publik')
@section('content')
<div class="admin-v1-heading"><div><p class="admin-v1-crumb">Pengaturan Sistem / Konten Publik</p><h1>Konten publik</h1><p>Kelola informasi publik secara terpusat.</p></div></div>
<nav class="f5-context-tabs" aria-label="Kelompok konten">@foreach($areas as $key=>$label)<a href="{{ route('admin.public-content.index',['area'=>$key]) }}" @if($area===$key) aria-current="page" @endif>{{ $label }}</a>@endforeach</nav>
@php
$legal=in_array($area,['privacy','terms'],true);
$liveRoute=['faq'=>'page.kontak','about'=>'page.tentang','contact'=>'page.kontak','privacy'=>'page.privasi','terms'=>'page.syarat-layanan'][$area];
$editorRows=array_map(fn($row,$i)=>['heading'=>$row['heading'],'body'=>implode("\n",$row['paragraphs']),'visible'=>$row['visible']?'1':'0','position'=>$i+1],$rows,array_keys($rows));
if(old('area')===$area&&is_array(old('rows'))&&count(old('rows'))<=31){$editorRows=[];foreach(old('rows') as $i=>$row){if(!is_array($row)||($row['remove']??null)==='1')continue;$heading=is_string($row['heading']??null)?$row['heading']:'';$body=is_string($row['body']??null)?$row['body']:'';if($heading===''&&$body===''&&$area==='faq'&&count(old('rows'))===1)continue;$editorRows[]=['heading'=>$heading,'body'=>$body,'visible'=>($row['visible']??'1')==='0'?'0':'1','position'=>count($editorRows)+1];}}
@endphp
<div class="pc-workspace">
@if($legal && $editable)<p class="pc-notice"><strong>Langsung ditampilkan setelah disimpan.</strong> Pengesahan legal dan aktivasi registrasi tetap terpisah.</p>@endif
@if(!$editable)<p>Dokumen yang berlaku atau tidak tersedia tidak dapat diedit di sini.</p><x-sg.action-link :href="route($liveRoute)" target="_blank" rel="noopener noreferrer" :arrow="true">Lihat halaman live</x-sg.action-link>
@else
@if($errors->any())<div class="form-error-summary" role="alert"><p>Periksa kembali isian berikut.</p><ul>@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div>@endif
<form method="POST" action="{{ route('admin.public-content.update') }}" class="support-form pc-form" data-public-content-editor data-area="{{ $area }}" data-limit="{{ $limit }}" data-wa-ready="{{ config('support.whatsapp_enabled')&&!config('pilot.mode')?'1':'0' }}">
@csrf @method('PUT')
<input type="hidden" name="area" value="{{ $area }}"><input type="hidden" name="version" value="{{ is_string(old('version'))&&old('area')===$area?old('version'):$version }}">
<textarea hidden data-pc-initial aria-hidden="true">{{ json_encode($editorRows,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE) }}</textarea>
@if($area==='contact')<textarea hidden data-pc-saved-faq aria-hidden="true">{{ json_encode($previewFaq,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE) }}</textarea>@endif
@if($area==='about')<textarea hidden data-pc-saved-channels aria-hidden="true">{{ json_encode(array_intersect_key($previewChannels,$channelNames),JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE) }}</textarea>@endif
<noscript><p role="alert">Aktifkan JavaScript untuk menggunakan editor dan pratinjau.</p></noscript>
@if($area==='faq')
<div class="pc-toolbar support-toolbar"><label>Status<select data-pc-filter><option value="all">Semua</option><option value="1">Aktif</option><option value="0">Nonaktif</option></select></label><label>Cari pertanyaan<input type="search" data-pc-search placeholder="Cari pertanyaan atau jawaban"></label><div class="support-actions"><x-sg.button type="button" data-pc-preview>Pratinjau</x-sg.button><x-sg.button type="button" variant="primary" data-pc-add>+ Tambah pertanyaan</x-sg.button></div></div>
<p class="muted pc-help">Susun dengan pegangan geser atau tombol Naik/Turun. Urutan mengacu pada seluruh daftar.</p>
<div data-pc-list class="pc-list"></div><p data-pc-empty hidden>Belum ada pertanyaan yang sesuai.</p>
@elseif($area==='contact')
<section class="pc-contact-intro"><div><h2>Pengantar halaman Kontak</h2><p class="muted">Judul, pengantar dan narasi kanal bantuan.</p><div data-pc-list class="pc-list"></div></div><aside class="pc-preview pc-intro-preview" aria-labelledby="pc-intro-preview-title"><h2 id="pc-intro-preview-title">Pratinjau pengantar</h2><div data-pc-live></div></aside></section>
<h2>Kontak &amp; media publik</h2><p class="muted">Kanal kosong tidak ditampilkan. Pilihan tampil hanya berlaku pada footer, Tentang dan Kontak. WhatsApp juga memerlukan aktivasi bantuan existing.</p>
<input type="hidden" name="channels_version" value="{{ is_string(old('channels_version'))&&old('area')==='contact'?old('channels_version'):$channelVersion }}">
<div class="pc-channel-grid">
@foreach($channelNames as $key=>$label)
@php
$channelValue=old('area')==='contact'?old('channels.'.$key.'.value',$channels['values'][$key]):$channels['values'][$key];
$channelValue=is_string($channelValue)?$channelValue:'';
$oldVisible=old('channels.'.$key.'.visible',$channels['visibility'][$key]?'1':'0');
$channelVisible=old('area')==='contact'&&is_scalar($oldVisible)?(string)$oldVisible==='1':$channels['visibility'][$key];
$icon=['official_whatsapp_number'=>'brand-whatsapp','support_email'=>'mail','social_instagram'=>'brand-instagram','social_youtube'=>'brand-youtube','social_tiktok'=>'brand-tiktok','support_url'=>'link'][$key];
@endphp
<section class="pc-channel-card" data-pc-channel="{{ $key }}" data-label="{{ $label }}" data-icon="{{ $icon }}"><div class="pc-channel-head"><svg class="icon" aria-hidden="true"><use href="#ic-{{ $icon }}"></use></svg><h3>{{ $label }}</h3><span class="state-tag" data-pc-channel-status>Belum diisi</span></div><label class="admin-v1-field">{{ $key==='official_whatsapp_number'?'Nomor resmi':($key==='support_email'?'Alamat email':'URL HTTPS') }}<input data-pc-channel-value name="channels[{{ $key }}][value]" type="{{ $key==='support_email'?'email':($key==='official_whatsapp_number'?'tel':'url') }}" maxlength="{{ \App\Services\PublicSiteSettings::FIELDS[$key]['max'] }}" value="{{ $channelValue }}"></label><input type="hidden" name="channels[{{ $key }}][visible]" value="0"><label class="support-confirm"><input data-pc-channel-visible type="checkbox" name="channels[{{ $key }}][visible]" value="1" @checked($channelVisible && trim($channelValue)!=='') @disabled(trim($channelValue)==='')> Tampilkan pada informasi publik</label></section>
@endforeach
</div>
@else
<div class="pc-doc-grid"><div class="pc-doc-editor"><div class="pc-toolbar"><div><h2>{{ $areas[$area] }}</h2><p class="muted pc-help">Gunakan teks biasa; setiap baris menjadi satu paragraf.</p></div><x-sg.button type="button" variant="secondary" data-pc-add>+ Tambah {{ $legal?'pasal':'bagian' }}</x-sg.button></div><div data-pc-list class="pc-list"></div><p data-pc-empty hidden>Tambahkan bagian untuk melanjutkan.</p></div>
<aside class="pc-doc-side"><section class="pc-action-panel"><h2>Simpan &amp; aksi</h2>@include('admin.public-content.actions',['previewLabel'=>'Pratinjau penuh'])</section><section class="pc-preview"><h2>Pratinjau langsung</h2><div data-pc-live aria-label="Pratinjau langsung"></div></section></aside></div>
@endif
@if(in_array($area,['faq','contact'],true))<section class="pc-save-strip">@include('admin.public-content.actions',['previewLabel'=>$area==='contact'?'Pratinjau Footer & Kontak':null])</section>@endif
<p class="pc-sr-only" role="status" data-pc-announcement></p>
</form>
<template data-pc-row-template><div class="pc-row" data-pc-row><div class="pc-row-head"><button type="button" class="pc-icon-button pc-drag" data-pc-drag draggable="true" aria-label="Geser untuk mengurutkan"><svg class="icon" aria-hidden="true"><use href="#ic-menu-2"></use></svg></button><span data-pc-number class="pc-number"></span><div class="pc-row-text"><strong data-pc-heading></strong><small data-pc-excerpt></small></div><span class="state-tag" data-pc-status></span><div class="pc-row-actions"><button class="pc-icon-button" type="button" data-pc-up aria-label="Naik">↑</button><button class="pc-icon-button" type="button" data-pc-down aria-label="Turun">↓</button><x-sg.action-link data-pc-edit aria-expanded="false">Edit</x-sg.action-link><x-sg.action-link :danger="true" data-pc-delete>Hapus</x-sg.action-link></div></div><div class="pc-row-fields" data-pc-fields hidden><label class="admin-v1-field">{{ $area==='faq'?'Pertanyaan':'Judul' }}<input data-pc-heading-input maxlength="180" required></label><label class="admin-v1-field">{{ $area==='faq'?'Jawaban':'Isi (satu paragraf per baris)' }}<textarea data-pc-body-input rows="4" maxlength="12000" required></textarea></label>@if($area==='faq')<label class="admin-v1-field">Status<select data-pc-visible><option value="1">Aktif</option><option value="0">Nonaktif</option></select></label>@endif<input type="hidden" data-pc-position></div></div></template>
<dialog class="f5-dialog" data-pc-delete-dialog aria-labelledby="pc-delete-title"><div class="f5-dialog-head"><h2 id="pc-delete-title">Hapus {{ $area==='faq'?'pertanyaan':'bagian' }}?</h2></div><p data-pc-delete-text></p><p>Perubahan berlaku setelah konten disimpan.</p><div class="f5-dialog-actions"><x-sg.button type="button" data-pc-cancel>Batal</x-sg.button><x-sg.button type="button" variant="destructive" data-pc-confirm-delete>Hapus</x-sg.button></div></dialog>
<dialog class="f5-dialog pc-full-preview" data-pc-preview-dialog aria-labelledby="pc-preview-title"><div class="f5-dialog-head"><h2 id="pc-preview-title">Pratinjau sebelum disimpan</h2><x-sg.button type="button" data-pc-close>Tutup</x-sg.button></div><p>Pratinjau isi yang belum disimpan. Tautan tidak aktif.</p><div data-pc-preview-body class="pc-preview-body"></div></dialog>
@endif
</div>
@endsection
