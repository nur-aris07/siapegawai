<section class="support-panel"><h2>Hubungi Kami</h2><p>Butuh jawaban atau bantuan personal? Gunakan WhatsApp resmi.</p>
@if($waUrl ?? null)<p>@include('support.whatsapp-link')</p><p>Membuka WhatsApp tidak mengirim pesan secara otomatis.</p>@else<p>WhatsApp bantuan belum tersedia.</p>@endif
<a href="{{ route('page.kontak') }}">Lihat kanal bantuan resmi</a></section>
