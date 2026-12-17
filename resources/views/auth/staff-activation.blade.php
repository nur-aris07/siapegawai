@extends('layouts.account')
@section('title','Aktivasi administrator')
@section('content')
<section class="account-panel"><div class="account-heading"><h1>Aktivasi administrator</h1><p>Tetapkan kata sandi sendiri untuk mengaktifkan undangan. Tautan berlaku sekali pakai.</p></div>
<form class="form-stack" method="POST" action="{{ route('staff.activation.accept') }}">@csrf
@include('components.form-errors')
<input type="hidden" name="token" value="{{ $token }}">
<label>Email<input type="email" name="email" value="{{ is_string($email)?$email:'' }}" required autocomplete="username"></label>
<label>Kata sandi baru<input type="password" name="password" required minlength="12" autocomplete="new-password"></label>
<label>Konfirmasi kata sandi<input type="password" name="password_confirmation" required minlength="12" autocomplete="new-password"></label>
<x-sg.button variant="primary" type="submit">Aktifkan akun</x-sg.button>
</form></section>
@endsection
