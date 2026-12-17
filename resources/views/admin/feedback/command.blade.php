@php($dialogId='support-'.$command.($next?'-'.$next:''))
<p><x-sg.button type="button" data-f5-dialog-open="{{ $dialogId }}">{{ $label }}</x-sg.button></p>
<dialog class="f5-dialog" id="{{ $dialogId }}" aria-labelledby="{{ $dialogId }}-title"><div class="f5-dialog-head"><h2 id="{{ $dialogId }}-title">{{ $label }}</h2></div>
<form class="support-form" method="POST" action="{{ route('admin.feedback.'.$command,$feedback->public_id) }}" data-support-submit>@csrf
<input type="hidden" name="revision" value="{{ $feedback->revision }}">
@if($command==='status')<input type="hidden" name="status" value="{{ $next }}">@endif
<p>{{ $help }}</p>
@if($command==='status' && $next==='closed')
<label>Keputusan tindak lanjut<select name="decision" required><option value="">Pilih keputusan</option>@foreach(\App\Services\SupportFeedbackService::DECISIONS as $value=>$text)<option value="{{ $value }}">{{ $text }}</option>@endforeach</select></label>
<label>Alasan / ringkasan tindak lanjut<textarea name="body" rows="5" minlength="12" maxlength="500" required></textarea></label>
@elseif($command==='note')
<label>Catatan atau rencana tindak lanjut<textarea name="body" rows="5" minlength="1" maxlength="1000" required></textarea></label>
@endif
<label class="support-confirm"><input type="checkbox" name="confirmed" value="1" required> Saya memahami tindakan ini dan ingin melanjutkan.</label>
<div class="support-actions"><x-sg.button variant="primary" type="submit">{{ $label }}</x-sg.button><x-sg.button type="button" data-f5-dialog-close>Batal</x-sg.button></div>
</form></dialog>
