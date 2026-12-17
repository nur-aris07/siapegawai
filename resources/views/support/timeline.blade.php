<section class="support-panel"><h2>Catatan &amp; riwayat internal</h2><ol class="support-timeline">
@foreach($events as $event)
<li><strong>{{ \App\Services\SupportFeedbackService::EVENTS[$event->kind] }}</strong><small>{{ $event->created_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</small>
@if($event->to_status)<p>{{ \App\Services\SupportFeedbackService::STATUSES[$event->to_status] }}</p>@endif
@if($event->decision)<p><strong>{{ \App\Services\SupportFeedbackService::DECISIONS[$event->decision] }}</strong></p>@endif
@if($event->body)<p class="support-text">{{ $event->body }}</p>@endif
</li>
@endforeach
</ol>@include('member.partials.pagination',['paginator'=>$events,'paginationLabel'=>'Halaman riwayat penanganan'])</section>
