{{-- JSON is escaped by Blade; JavaScript reads as text and never inserts it as HTML. --}}
@if(session('success'))<p hidden data-toast-message data-toast-type="success">{{ session('success') }}</p>@endif
@if(session('status'))<p hidden data-toast-message data-toast-type="info">{{ session('status') }}</p>@endif
@if(session('warning'))<p hidden data-toast-message data-toast-type="warning">{{ session('warning') }}</p>@endif
@if(session('error'))<p hidden data-toast-message data-toast-type="error">{{ session('error') }}</p>@endif
<div id="notification-region" class="notification-region" role="region" aria-label="Notifikasi"></div>

<div id="notification-announcer" class="sr-only" role="status" aria-live="polite" aria-atomic="true"></div>
<div id="notification-urgent" class="sr-only" role="alert" aria-atomic="true"></div>
