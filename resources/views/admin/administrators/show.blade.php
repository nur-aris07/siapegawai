@extends('layouts.admin')
@section('title','Detail administrator')
@section('content')
<div class="admin-v1-heading"><div><x-sg.action-link :href="route('admin.administrators.index')">← Semua administrator</x-sg.action-link><h1>{{ $account->name }}</h1><p>{{ $account->email }}</p></div></div>
<div class="administrator-detail"><section class="admin-v1-panel administrator-table" data-administrator-table="audit" data-url="{{ \App\Support\PublicReference::url('admin.administrators.show',$account) }}"><h2>Riwayat tindakan administrator</h2><div class="admin-v1-filters"><label class="admin-v1-field">Cari riwayat<input type="search" data-table-search maxlength="120"></label><label class="admin-v1-field">Jenis tindakan<select data-table-filter="kind"><option value="">Semua tindakan</option>@foreach($actions as $key=>$label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select></label></div>
@include('admin.administrators.table',['headers'=>['Waktu (WIB)','Tindakan','Keterangan']])</section><div class="administrator-side"><section class="admin-v1-panel"><h2>Informasi akun</h2><dl class="status-details"><dt>Role</dt><dd>{{ $account->role==='superadmin'?'Superadmin':'Admin operasional' }}</dd><dt>Status</dt><dd>@include('admin.administrators.status')</dd><dt>Aktif sejak</dt><dd>{{ $account->activated_at?->timezone('Asia/Jakarta')->format('d M Y H:i') ?? '—' }}</dd><dt>Asal akun</dt><dd>{{ $invited?'Undangan administrator':'Akun existing' }}</dd></dl></section>
@if($account->role==='superadmin')
<section class="admin-v1-panel"><h2>Akun dilindungi</h2><p>Superadmin tidak dapat diubah melalui workspace ini.</p></section>
@elseif(($account->status==='pending' && $invited) || $account->status==='active' || ($account->status==='suspended' && $previouslyActive && $account->suspended_at))
@php
$resend=$account->status==='pending';
$action=$account->status==='active'?'suspend':'restore';
$label=$resend?'Kirim ulang undangan':($action==='suspend'?'Tangguhkan administrator':'Pulihkan administrator');
@endphp
<section class="admin-v1-panel"><h2>Keamanan &amp; status akun</h2><p>{{ $resend?'Tautan baru membatalkan tautan sebelumnya. Pengiriman bergantung pada konfigurasi email.':'Sesi lama dicabut. Pemulihan akun mewajibkan login baru.' }}</p>
<x-sg.button :variant="!$resend && $action==='suspend'?'destructive':'primary'" type="button" data-f5-dialog-open="administrator-security">{{ $label }}</x-sg.button>
<dialog class="f5-dialog" id="administrator-security" aria-labelledby="administrator-security-title" @if($errors->any() && old('_f5_dialog')==='administrator-security') data-f5-reopen @endif>
<div class="f5-dialog-head"><h2 id="administrator-security-title">{{ $label }}</h2></div>
<form class="admin-v1-action-form" method="POST" action="{{ \App\Support\PublicReference::url($resend?'admin.administrators.resend':'admin.administrators.status',$account) }}">
@csrf
<input type="hidden" name="_f5_dialog" value="administrator-security">
@if(!$resend)<input type="hidden" name="action" value="{{ $action }}">@endif
@include('components.form-errors')
@include('admin.administrators.critical-fields')
<div class="administrator-actions"><x-sg.button :variant="!$resend && $action==='suspend'?'destructive':'primary'" type="submit">{{ $label }}</x-sg.button><x-sg.button type="button" data-f5-dialog-close>Batal</x-sg.button></div>
</form></dialog></section>
@endif
</div></div>
@endsection
