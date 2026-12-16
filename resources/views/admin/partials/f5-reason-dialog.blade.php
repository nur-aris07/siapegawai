@if($rowAction ?? false)<x-sg.action-link :danger="true" data-f5-dialog-open="{{ $dialogId }}">{{ $actionLabel }}</x-sg.action-link>@else<x-sg.button variant="destructive" type="button" data-f5-dialog-open="{{ $dialogId }}">{{ $actionLabel }}</x-sg.button>@endif
<dialog class="f5-dialog" id="{{ $dialogId }}" aria-labelledby="{{ $dialogId }}-title" @if($errors->any() && old('_f5_dialog') === $dialogId) data-f5-reopen @endif>
 <div class="f5-dialog-head"><h2 id="{{ $dialogId }}-title">{{ $actionLabel }}</h2><x-sg.button variant="secondary" :compact="true" type="button" data-f5-dialog-close aria-label="Tutup dialog">Tutup</x-sg.button></div>
 @if($errors->any()) @include('components.form-errors') @endif
 <p>{{ $consequence }}</p>
 <form method="POST" action="{{ $actionUrl }}" class="admin-v1-action-form">@csrf
  <input type="hidden" name="_f5_dialog" value="{{ $dialogId }}">
  <label class="admin-v1-field">Alasan<textarea name="{{ $reasonName ?? 'reason' }}" required minlength="{{ $minReason ?? 10 }}" maxlength="500" rows="3">{{ old('_f5_dialog') === $dialogId ? old($reasonName ?? 'reason') : '' }}</textarea></label>
  @if($needsConfirmed ?? false)<label class="check-line"><input name="confirmed" type="checkbox" value="1" required> Konfirmasi pencabutan akses</label>@endif
  <div class="f5-dialog-actions"><x-sg.button variant="destructive">{{ $actionLabel }}</x-sg.button><x-sg.button variant="secondary" type="button" data-f5-dialog-close>Batal</x-sg.button></div>
 </form>
</dialog>
