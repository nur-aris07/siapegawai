@extends('layouts.admin')
@section('title','Ubah klasifikasi konten')
@section('content')
<div class="admin-v1-heading"><div><p class="admin-v1-crumb"><a href="{{ route('admin.learning.content-access',['kind'=>$kind]) }}">Klasifikasi Konten</a> / Ubah</p><h1>Ubah klasifikasi konten</h1><p>Tinjau akses sebelum mengonfirmasi perubahan.</p></div></div>
<section class="admin-v1-panel pkg-detail-narrow"><div class="pkg-request-summary"><div><h2>{{ $title }}</h2><p class="pkg-muted">{{ $code }}</p></div><span class="pkg-status">{{ ['general'=>'Umum','package'=>'Khusus paket','enrollment'=>'Enrollment manual'][$item->entitlement_access]??'Tidak dikenal' }}</span></div>
<form class="pkg-detail-form" method="POST" action="{{ route('admin.learning.content-access.save') }}">@csrf
<input type="hidden" name="kind" value="{{ $kind }}"><input type="hidden" name="id" value="{{ $item->id }}"><input type="hidden" name="expected_access" value="{{ $item->entitlement_access }}">
<label>Klasifikasi baru<select name="access">@foreach(($kind==='class'?['general'=>'Umum','package'=>'Khusus paket','enrollment'=>'Enrollment manual']:['general'=>'Umum','package'=>'Khusus paket']) as $key=>$label)<option value="{{ $key }}" @selected(old('access',$item->entitlement_access)===$key)>{{ $label }}</option>@endforeach</select></label>
<div class="pkg-notice"><strong>Dampak perubahan</strong><p>Umum dapat diakses peserta aktif; khusus paket hanya melalui hak paket. @if($kind==='class') Kelas otomatis harus tanpa batas kapasitas. Enrollment manual memerlukan pemberian akses admin. @endif Status publikasi dan histori tidak berubah.</p></div>
<label class="pkg-check"><input type="checkbox" name="confirmed" value="1" required> Saya memahami dampak perubahan hak akses ini.</label>
<div class="pkg-modal-buttons"><button type="submit" class="button button-primary">Konfirmasi dan simpan</button><a class="button button-outline" href="{{ route('admin.learning.content-access',['kind'=>$kind]) }}">Batal</a></div></form></section>
@endsection
