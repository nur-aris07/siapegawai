@extends('layouts.admin')
@section('title','Detail feedback')
@section('content')
<div class="admin-v1-heading"><div><p class="admin-v1-crumb">Manajemen Pengguna / <a href="{{ route('admin.feedback.index') }}">Feedback masuk</a> / {{ $feedback->reference }}</p><h1>{{ $feedback->subject }}</h1><p>{{ $feedback->reference }} · {{ $feedback->created_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</p></div></div>
@include('support.errors')
<div class="support-detail"><div><section class="support-panel"><h2>Isi feedback</h2><dl class="status-details"><dt>Peserta</dt><dd>{{ $feedback->owner?->name ?? '—' }}</dd><dt>Kategori</dt><dd>{{ \App\Services\SupportFeedbackService::CATEGORIES[$feedback->category] }}</dd><dt>Area</dt><dd>{{ \App\Services\SupportFeedbackService::AREAS[$feedback->area] ?? '—' }}</dd></dl><p class="support-text">{{ $feedback->body }}</p></section>@include('support.timeline')</div><div><section class="support-panel"><h2>Status &amp; tindakan</h2>@include('support.status',['status'=>$feedback->status])<p>{{ $feedback->restricted?'Akses terbatas untuk superadmin.':'Akses penanganan sesuai kategori.' }}</p>
@if($feedback->status!=='closed')
@foreach(\App\Services\SupportFeedbackService::NEXT[$feedback->status] as $next)
@include('admin.feedback.command',['command'=>'status','next'=>$next,'label'=>$next==='closed'?'Tutup feedback':'Tandai ditinjau','help'=>$next==='closed'?'Pilih keputusan dan jelaskan tindak lanjut sebelum menutup feedback.':'Tandai bahwa masukan sudah ditinjau. Status hanya untuk administrator.'])
@endforeach
@include('admin.feedback.command',['command'=>'note','next'=>null,'label'=>'Tambah catatan internal','help'=>'Catatan hanya dapat dibaca admin yang berwenang.'])
@else<p>Feedback ditutup. Keputusan dan catatan internal tetap tersedia, tidak dapat diubah.</p>@endif
</section></div></div>
@endsection
