 <form method="POST" action="{{ route('admin.participants.store') }}" class="admin-v1-action-form">
  @csrf
  @if($inDialog ?? false)<input type="hidden" name="_f5_dialog" value="invite-participant">@endif
  <label class="admin-v1-field" for="participant-invite-name">Nama lengkap
   <input id="participant-invite-name" name="name" required minlength="2" maxlength="120" autocomplete="name" value="{{ old('name') }}">
  </label>
  @error('name')<p class="field-error" role="alert">{{ $message }}</p>@enderror
  <label class="admin-v1-field" for="participant-invite-email">Email peserta
   <input id="participant-invite-email" name="email" type="email" required maxlength="255" autocomplete="off" value="{{ old('email') }}">
  </label>
  @error('email')<p class="field-error" role="alert">{{ $message }}</p>@enderror
@unless(config('pilot.mode'))
  <label class="admin-v1-field" for="participant-invite-wa">Nomor WhatsApp peserta (opsional)
   <input id="participant-invite-wa" name="whatsapp_number" inputmode="tel" maxlength="24" autocomplete="off" value="{{ old('whatsapp_number') }}" placeholder="08… atau 628…">
  </label>
@endunless
  @error('whatsapp_number')<p class="field-error" role="alert">{{ $message }}</p>@enderror
  <p class="admin-v1-muted">Email dikirimi tautan sekali pakai melalui fitur pemulihan password. Password dan tautan rahasia tidak ditampilkan kepada admin. Kesediaan pengiriman email harus diperiksa pada lingkungan operasional.</p>
  @include('admin.administrators.critical-fields')
  <div class="account-actions"><x-sg.button variant="primary" type="submit">Buat akun &amp; kirim undangan</x-sg.button> @if($inDialog ?? false)<x-sg.button variant="secondary" type="button" data-f5-dialog-close>Batal</x-sg.button>@else<x-sg.button variant="secondary" :href="route('admin.participants.index')">Batal</x-sg.button>@endif</div>
 </form>
