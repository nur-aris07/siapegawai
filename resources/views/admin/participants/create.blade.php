@extends('layouts.admin')
@section('title','Tambah Peserta')
@section('content')
<div class="admin-v1-heading"><div><p class="admin-v1-crumb"><a href="{{ route('admin.participants.index') }}">Direktori peserta</a> / Tambah peserta</p><h1>Tambah peserta</h1><p>Undang peserta dengan akun GRATIS. Peserta menetapkan password dan menyetujui kebijakan sendiri.</p></div></div>
<section class="admin-v1-panel" aria-labelledby="invite-participant-title">
 <h2 id="invite-participant-title">Informasi peserta</h2>
 <p>Hanya Superadmin yang dapat membuat undangan. Akun dibuat dalam status <strong>menunggu onboarding</strong>, tanpa akses premium.</p>
 @include('admin.participants.invite-form')

</section>
@endsection
