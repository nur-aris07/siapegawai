@extends('layouts.workspace')
@section('title','Bantuan & Feedback')
@section('content')
<div class="support-narrow"><div class="workspace-heading"><div><h1>Bantuan &amp; Feedback</h1><p>Sampaikan masukan untuk membantu kami memperbaiki SIAPEGAWAI.</p></div></div>
<section class="support-panel"><h2>Kirim Feedback</h2><p>Untuk masukan dan evaluasi produk. Jika membutuhkan jawaban pribadi, hubungi kami melalui WhatsApp.</p>
@if(empty($feedbackThrottleMessage) && session('feedback_received'))<p class="state-tag support-status-closed" role="status" data-support-receipt>Terima kasih. Feedback berhasil diterima.</p>@endif
@if(!empty($feedbackThrottleMessage))
<div class="account-alert account-alert-danger" role="alert" tabindex="-1" data-support-errors data-support-throttled><strong>Feedback belum terkirim.</strong><p>{{ $feedbackThrottleMessage }}</p></div>
@else
@include('support.errors')
@endif
<form method="POST" action="{{ route('member.feedback.store') }}" class="support-form" data-support-submit>
@csrf<input type="hidden" name="submission_key" value="{{ $key }}">
<label>Kategori<select name="category" required><option value="">Pilih kategori</option>@foreach(\App\Services\SupportFeedbackService::CATEGORIES as $value=>$label)<option value="{{ $value }}" @selected(($draft['category']??'')===$value)>{{ $label }}</option>@endforeach</select></label>
<label>Area terkait (opsional)<select name="area"><option value="">Tidak ditentukan</option>@foreach(\App\Services\SupportFeedbackService::AREAS as $value=>$label)<option value="{{ $value }}" @selected(($draft['area']??'')===$value)>{{ $label }}</option>@endforeach</select></label>
<label>Judul<input name="subject" minlength="5" maxlength="120" required value="{{ $draft['subject']??'' }}"></label>
<label>Deskripsi<textarea name="body" rows="6" minlength="20" maxlength="2000" required aria-describedby="feedback-privacy">{{ $draft['body']??'' }}</textarea></label>
<p id="feedback-privacy" class="muted">Jangan sertakan password, OTP, NIK, bukti pembayaran, data rekening, atau kunci jawaban. Masukan ditangani oleh administrator sesuai lingkup akses.</p>
<div class="support-actions"><x-sg.button variant="primary" type="submit">Kirim feedback</x-sg.button></div></form></section>
@include('support.channels',['waUrl'=>app(\App\Services\WhatsAppLinkService::class)->supportUrl(),'waLabel'=>'Hubungi WhatsApp resmi'])</div>
@endsection
