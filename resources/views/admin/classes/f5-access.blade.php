<section class="admin-v1-panel admin-v1-catalog-topics"><div class="admin-v1-panel-top"><div><h2>Peserta &amp; akses</h2><p>Peserta dengan akses aktif.</p></div>@if(auth()->user()->role === 'superadmin')<x-sg.button variant="primary" :compact="true" type="button" data-f5-dialog-open="grant-class">+ Berikan akses manual</x-sg.button>@endif</div>
<form class="f5-roster-search" method="GET" action="{{ \App\Support\PublicReference::url('admin.classes.edit',$learningClass) }}"><input type="hidden" name="tab" value="access"><label class="admin-v1-field">Cari peserta<input type="search" name="q" maxlength="100" value="{{ $rosterSearch }}" placeholder="Nama atau email"></label><x-sg.button variant="secondary" :compact="true" type="submit">Terapkan</x-sg.button><x-sg.action-link :href="\App\Support\PublicReference::url('admin.classes.edit',[$learningClass,'tab'=>'access'])">Reset</x-sg.action-link></form>
@if(auth()->user()->role === 'superadmin')
<p>Hanya Superadmin dapat memberikan/mencabut akses. {{ \App\Support\PublicReference::enabled() ? 'Cari peserta aktif melalui nama atau email.' : 'Gunakan ID peserta aktif dari Direktori peserta.' }} Tidak perlu membuat akun baru.</p>
<dialog id="grant-class" class="f5-dialog" aria-labelledby="grant-class-title" @if($errors->any() && old('_f5_dialog')==='grant-class') data-f5-reopen @endif><div class="f5-dialog-head"><h2 id="grant-class-title">Berikan akses manual</h2><x-sg.button variant="secondary" :compact="true" type="button" data-f5-dialog-close>Tutup</x-sg.button></div>
 @if($errors->any()) @include('components.form-errors') @endif<form method="POST" class="admin-v1-action-form" action="{{ \App\Support\PublicReference::url('admin.classes.enroll',$learningClass) }}">@csrf<input type="hidden" name="_f5_dialog" value="grant-class">
@if(\App\Support\PublicReference::enabled())
<label class="admin-v1-field">Peserta<select name="user_id" required><option value="">Cari nama atau email melalui pencarian peserta di halaman ini</option>@foreach($participantChoices as $choice)<option value="{{ \App\Support\PublicReference::value($choice) }}">{{ $choice->name }} — {{ $choice->email }}</option>@endforeach</select></label>
@else
<label class="admin-v1-field">ID peserta<input type="number" name="user_id" min="1" required value="{{ old('user_id') }}"></label>
@endif
<label class="admin-v1-field">Alasan pemberian akses<textarea name="reason" minlength="12" maxlength="500" required rows="2">{{ old('reason') }}</textarea></label>
<label class="check-line"><input type="checkbox" name="confirmed" value="1" required> Saya menyetujui pemberian akses kelas ini.</label>
<div class="f5-dialog-actions"><x-sg.button variant="primary" type="submit">Berikan akses kelas</x-sg.button><x-sg.button variant="secondary" type="button" data-f5-dialog-close>Batal</x-sg.button></div>
</form></dialog>
@else
<p>Admin Operasional bisa mengelola materi, tetapi pemberian akses hanya tersedia untuk Superadmin.</p>
@endif
<div class="table-scroll"><table class="data-table admin-v1-table"><thead><tr><th>Peserta</th><th>Email</th><th>Aksi</th></tr></thead><tbody>
@forelse($enrollments as $enrollment)
<tr><td>{{ $enrollment->user?->name ?? 'Akun tidak ditemukan' }}</td><td>{{ $enrollment->user?->email ?? '—' }}</td><td>
@if(auth()->user()->role === 'superadmin' && $enrollment->user)
@include('admin.partials.f5-reason-dialog',['dialogId'=>'revoke-'.\App\Support\PublicReference::value($enrollment->user),'actionLabel'=>'Cabut akses','actionUrl'=>\App\Support\PublicReference::url('admin.classes.revoke',[$learningClass,$enrollment->user]),'consequence'=>'Akses peserta ini dicabut. Riwayat tidak dihapus.','minReason'=>12,'needsConfirmed'=>true,'rowAction'=>true])
@else
—
@endif
</td></tr>
@empty
<tr><td colspan="3">Belum ada peserta dengan akses aktif.</td></tr>
@endforelse
</tbody></table></div><div class="f5-qc-pagination"><span>{{ $enrollments->firstItem() ?? 0 }}–{{ $enrollments->lastItem() ?? 0 }} dari {{ $enrollments->total() }} peserta</span><div>@if($enrollments->previousPageUrl())<x-sg.button variant="secondary" :compact="true" :href="$enrollments->previousPageUrl()">Sebelumnya</x-sg.button>@endif @if($enrollments->nextPageUrl())<x-sg.button variant="secondary" :compact="true" :href="$enrollments->nextPageUrl()">Berikutnya</x-sg.button>@endif</div></div>
</section>
