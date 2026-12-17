@extends('layouts.admin')
@section('title','Detail Peserta')
@section('content')
@if(config('pilot.mode') && auth()->user()->role==='superadmin' && app(\App\Services\PilotAccessService::class)->grant($participant)?->status==='active')
<section class="admin-v1-panel"><h2>Akses cohort pilot</h2><x-sg.button variant="destructive" :compact="true" type="button" data-f5-dialog-open="revoke-pilot">Cabut akses memulai baru</x-sg.button><dialog id="revoke-pilot" class="f5-dialog" aria-labelledby="revoke-pilot-title"><div class="f5-dialog-head"><h2 id="revoke-pilot-title">Cabut akses memulai baru</h2><x-sg.button variant="secondary" :compact="true" type="button" data-f5-dialog-close>Tutup</x-sg.button></div><form method="POST" action="{{ \App\Support\PublicReference::url('pilot.revoke',$participant) }}">@csrf
<label>Alasan pencabutan<input name="reason" required maxlength="500"></label><x-sg.button variant="destructive" type="submit">Cabut akses memulai baru</x-sg.button><x-sg.button variant="secondary" type="button" data-f5-dialog-close>Batal</x-sg.button></form></dialog></section>
@endif
<div class="admin-v1-heading"><div><p class="admin-v1-crumb"><a href="{{ route('admin.participants.index') }}">Direktori peserta</a> / Detail akun</p><h1>Detail peserta</h1><p>Informasi akun dan pengamanan akses tanpa mengubah hasil tryout.</p></div></div>
<div class="f5-detail-grid f5-detail-62 f5-participant-detail">
<div class="f5-detail-side">
 <section class="admin-v1-panel">
  <h2>Identitas dan akses</h2>
  <dl class="status-details">
   <dt>Nama</dt><dd>{{ $participant->name }}</dd>
   <dt>Email</dt><dd>{{ $participant->email }}</dd>
   <dt>Status akun</dt><dd>{{ ['active'=>'Aktif','pending'=>'Menunggu aktivasi','rejected'=>'Ditolak','suspended'=>'Ditangguhkan'][$participant->status] ?? $participant->status }}</dd>
   @php($waContact=app(\App\Services\WhatsAppLinkService::class)->participantUrl(auth()->user(),$participant))
   @if($waContact)<dt>Kontak</dt><dd>@include('support.whatsapp-link',['waUrl'=>$waContact,'waLabel'=>'Hubungi peserta via WhatsApp'])</dd>@endif
   <dt>Terdaftar</dt><dd>{{ $participant->created_at?->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</dd>
   <dt>Asal akun</dt><dd>{{ $adminInvitation ? 'Ditambahkan superadmin (undangan)' : ($registration ? 'Registrasi website' : ($googleIdentity ? 'Pendaftaran Google' : 'Akun tanpa riwayat registrasi web')) }}</dd>
    <dt>Referensi registrasi</dt><dd>{{ $registration?->reference_code ?? 'Tidak ada pendaftaran web' }}</dd>
   <dt>Status registrasi</dt><dd>{{ $registration?->status ?? 'Tidak tercatat' }}</dd>
   <dt>Grant member</dt><dd>{{ $memberGrant?->status ?? 'Belum ada' }}</dd>
   <dt>Percobaan CAT</dt><dd>{{ $attemptCount }}</dd>
  </dl>
  @if($adminInvitation && $participant->status === 'pending')
    <section aria-labelledby="admin-invite-status-title">
      <h3 id="admin-invite-status-title">Onboarding undangan</h3>
      <p>{{ $invitationPasswordSet ? 'Password telah diatur peserta. Menunggu persetujuan kebijakan oleh pemilik akun.' : 'Menunggu peserta membuka tautan undangan dan mengatur password.' }}</p>
      @if(! $invitationPasswordSet && auth()->user()->role === 'superadmin')
      <form method="POST" action="{{ \App\Support\PublicReference::url('admin.participants.invitation.resend', $participant) }}">
       @csrf
       @include('admin.administrators.critical-fields')
       <x-sg.button variant="secondary" :compact="true" type="submit">Kirim ulang tautan pengaturan password</x-sg.button>
      </form>
      @endif
      <p class="admin-v1-muted">Email hanya dikirim melalui password broker; tautan dan token tidak ditampilkan kepada admin.</p>
    </section>
   @endif
   @if(auth()->user()->role === 'superadmin' && $registration?->status === 'pending')
   <p class="admin-v1-muted">Aktivasi akun pending hanya melalui proses verifikasi pendaftaran.</p>
   <x-sg.action-link :arrow="true" :href="\App\Support\PublicReference::url('registration.show', $participant)" class="admin-v1-inline-link">Tinjau registrasi</x-sg.action-link>
  @endif
 </section>

<section class="admin-v1-panel" aria-labelledby="member-plan-title">
 <h2 id="member-plan-title">Paket peserta</h2>
 <p><strong>{{ $currentMemberPlan['plan']->name }}</strong> — {{ $currentMemberPlan['plan']->is_paid ? 'Paket berbayar' : 'Gratis (Pejuang)' }}</p>
 <p class="admin-v1-muted">Paket melekat pada akun peserta, bukan akses per Quiz Kilat. Paket berbayar harus didukung konfirmasi administrasi yang nyata.</p>
 <p class="admin-v1-muted">Kuota hari ini ({{ $qqQuotaToday['bucket_date_wib'] }} WIB):
  @if(!$qqQuotaToday['allowed'])
   Belum dikonfigurasi untuk paket ini.
  @elseif($qqQuotaToday['unlimited'])
   Unlimited · {{ $qqQuotaToday['consumed'] }} digunakan.
  @else
   {{ $qqQuotaToday['remaining'] }} tersisa dari {{ $qqQuotaToday['daily_limit'] }} · {{ $qqQuotaToday['consumed'] }} digunakan.
  @endif
 </p>
 @if(auth()->user()->role === 'superadmin' && $participant->status === 'active')
<x-sg.button variant="primary" type="button" data-f5-dialog-open="participant-plan">Perbarui paket peserta</x-sg.button>
<dialog class="f5-dialog" id="participant-plan" aria-labelledby="participant-plan-title" @if($errors->any() && old('_f5_dialog') === 'participant-plan') data-f5-reopen @endif >
<div class="f5-dialog-head"><h2 id="participant-plan-title">Perbarui paket peserta</h2><x-sg.button variant="secondary" :compact="true" type="button" data-f5-dialog-close>Tutup</x-sg.button></div>
 @if($errors->any()) @include('components.form-errors') @endif
 <form method="POST" action="{{ \App\Support\PublicReference::url('admin.participants.plan',$participant) }}" class="admin-v1-action-form">
  @csrf <input type="hidden" name="_f5_dialog" value="participant-plan">
  <label class="admin-v1-field" for="member-plan-select">Paket peserta
   <select id="member-plan-select" name="member_plan_id" required>
    @foreach($memberPlans as $plan)
     <option value="{{ \App\Support\PublicReference::value($plan) }}" @selected($plan->id === $currentMemberPlan['plan']->id)>{{ $plan->name }}{{ $plan->is_paid ? ' — berbayar' : ' — gratis' }}</option>
    @endforeach
   </select>
  </label>
  <label class="admin-v1-field" for="member-plan-ends">Masa akhir paket berbayar (WIB, opsional)
   <input id="member-plan-ends" type="datetime-local" name="ends_at" value="{{ $currentMemberPlan['active_membership']?->ends_at?->timezone('Asia/Jakarta')->format('Y-m-d\TH:i') }}">
  </label>
  <label class="admin-v1-field" for="member-plan-reason">Referensi/alasan penetapan paket (wajib)
   <textarea id="member-plan-reason" name="reason" required minlength="12" maxlength="500" rows="3" placeholder="Catatan keputusan administrasi atau konfirmasi pembayaran yang benar-benar diterima"></textarea>
  </label>
  <label class="check-line"><input type="checkbox" name="confirmed" value="1" required><span>Saya telah memverifikasi dasar penetapan paket, bukan pemberian grant Quiz Kilat.</span></label>
  <div class="f5-dialog-actions"><x-sg.button variant="primary" type="submit">Perbarui paket peserta</x-sg.button><x-sg.button variant="secondary" type="button" data-f5-dialog-close>Batal</x-sg.button></div></form>
</dialog>
 @endif
</section>
</div>
<aside class="f5-detail-side">
 <section class="admin-v1-panel">
  <h2>Keamanan akun</h2>
  @if(auth()->user()->role !== 'superadmin')
   <p>Perubahan status hanya dapat dilakukan oleh Superadmin.</p>
  @elseif($participant->status === 'active' || $participant->status === 'suspended')
   <p>{{ $participant->status === 'active' ? 'Tangguhkan akses ke CAT dan dashboard privat. Riwayat tryout tetap disimpan.' : 'Aktifkan kembali akses yang sebelumnya ditangguhkan. Tidak membuat grant baru atau mengubah keputusan registrasi.' }}</p>
<x-sg.button :variant="$participant->status === 'active' ? 'destructive' : 'primary'" type="button" data-f5-dialog-open="participant-status">{{ $participant->status === 'active' ? 'Tangguhkan peserta' : 'Aktifkan kembali' }}</x-sg.button>
<dialog class="f5-dialog" id="participant-status" aria-labelledby="participant-status-title" @if($errors->any() && old('_f5_dialog') === 'participant-status') data-f5-reopen @endif >
<div class="f5-dialog-head"><h2 id="participant-status-title">{{ $participant->status === 'active' ? 'Tangguhkan peserta' : 'Aktifkan kembali' }}</h2><x-sg.button variant="secondary" :compact="true" type="button" data-f5-dialog-close>Tutup</x-sg.button></div>
 @if($errors->any()) @include('components.form-errors') @endif
<p>{{ $participant->status === 'active' ? 'Akses CAT dan dashboard privat akan ditangguhkan. Riwayat tetap tersimpan.' : 'Akses sebelumnya dipulihkan tanpa membuat grant baru atau mengubah keputusan registrasi.' }}</p>
   <form method="POST" class="admin-v1-action-form" action="{{ \App\Support\PublicReference::url('admin.participants.status', $participant) }}">
    @csrf <input type="hidden" name="_f5_dialog" value="participant-status">
<label>Password Anda<input name="current_password" type="password" autocomplete="current-password" required></label>
    <input type="hidden" name="action" value="{{ $participant->status === 'active' ? 'suspend' : 'restore' }}">
    <label class="admin-v1-field" for="participant-reason">Alasan tindakan (wajib, minimal 12 karakter)<textarea id="participant-reason" name="reason" required minlength="12" maxlength="500" rows="4">{{ old('reason') }}</textarea></label>
    <label class="check-line"><input type="checkbox" name="confirmed" value="1" required><span>Saya telah memeriksa akun dan menyetujui pencatatan audit tindakan ini.</span></label>
    <x-sg.button :variant="$participant->status === 'active' ? 'destructive' : 'primary'" type="submit">{{ $participant->status === 'active' ? 'Tangguhkan peserta' : 'Aktifkan kembali' }}</x-sg.button>
   <x-sg.button variant="secondary" type="button" data-f5-dialog-close>Batal</x-sg.button></form>
</dialog>
  @else
   <p>Akun belum aktif atau ditolak. {{ $adminInvitation ? 'Peserta perlu menyelesaikan password dan persetujuan kebijakan melalui undangan.' : 'Gunakan alur verifikasi Registrasi apabila tersedia.' }} Perubahan status langsung tidak tersedia di sini.</p>
  @endif
 </section>
<section class="admin-v1-panel">
 <h2>Audit pengamanan akun</h2>
 @forelse($accountAudits as $entry)
  <div class="admin-v1-topic-row"><strong>{{ $entry->action === 'participant.suspend' ? 'Penangguhan' : 'Aktivasi kembali' }}</strong>
   <p class="admin-v1-muted">{{ $entry->created_at?->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB · {{ data_get($entry->after_summary, 'reason', 'Tanpa catatan') }}</p></div>
 @empty
  <p class="admin-v1-muted">Belum ada tindakan keamanan akun yang tercatat.</p>
 @endforelse
</section>
</aside>
</div>
@endsection
