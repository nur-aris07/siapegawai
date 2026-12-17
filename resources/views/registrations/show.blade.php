@extends('layouts.admin')
@section('title','Detail Registrasi')
@section('content')
<div class="admin-page-head"><div><x-sg.action-link :href="route('registration.index')" class="admin-breadcrumb text-link">← Kembali ke registrasi</x-sg.action-link><h1>Detail registrasi</h1><p>Lihat status pendaftaran otomatis atau tindak lanjut permohonan pending historis.</p></div></div>
<section class="admin-section admin-detail"><dl class="status-details"><dt>Referensi</dt><dd>{{ $registration->reference_code }}</dd><dt>Nama</dt><dd>{{ $user->name }}</dd><dt>Email</dt><dd>{{ $user->email }}</dd><dt>WhatsApp</dt><dd>{{ $user->whatsapp_number }}</dd><dt>Status</dt><dd><span class="state-tag">{{ $registration->status === 'active' && $registration->reviewed_by === null ? 'Aktif otomatis — GRATIS' : $registration->status }}</span></dd><dt>Waktu daftar</dt><dd>{{ $registration->submitted_at?->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</dd></dl></section>
@if($registration->status === 'pending')<section class="admin-section admin-detail"><h2>Ambil keputusan</h2><p>Hanya lakukan tindakan setelah konfirmasi eksternal diperiksa.</p><form class="form-stack" method="POST" action="{{ \App\Support\PublicReference::url('registration.decide', $user) }}">@csrf
<label>Keputusan<select name="decision" required><option value="">Pilih keputusan</option><option value="approve">Setujui &amp; aktifkan akun</option><option value="reject">Tolak pendaftaran</option></select></label>
<label>Referensi konfirmasi WhatsApp (opsional)<input name="external_reference" maxlength="120" value="{{ old('external_reference') }}" placeholder="Tanggal percakapan / referensi internal"></label>
<label>Catatan internal (min. 10 karakter)<textarea name="admin_note" rows="4" required maxlength="1000" placeholder="Tuliskan hasil pemeriksaan dan alasan keputusan.">{{ old('admin_note') }}</textarea></label>
<label class="check-line"><input type="checkbox" name="confirmed_external" value="1" required><span>Saya telah memeriksa konfirmasi eksternal. Keputusan ini akan tercatat dalam audit log.</span></label>
<label>Password Anda<input name="current_password" type="password" autocomplete="current-password" required></label>
<x-sg.button variant="primary" type="submit">Simpan keputusan</x-sg.button>
</form></section>@elseif($registration->status === 'active' && $registration->reviewed_by === null)
<section class="admin-section admin-detail"><h2>Registrasi gratis otomatis</h2><p>Akun aktif tanpa approval admin atau konfirmasi pembayaran. Paket dasar mengikuti kebijakan sistem; hak premium tidak diberikan melalui pendaftaran ini.</p><p>Diaktifkan pada {{ $user->activated_at?->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB.</p></section>
@else<section class="admin-section admin-detail"><p>Keputusan administrasi: {{ $registration->reviewed_at?->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB.</p></section>@endif
@endsection
