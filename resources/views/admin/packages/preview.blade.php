@extends('layouts.admin')
@section('title','Pratinjau paket')
@section('content')
<div class="admin-v1-heading"><div><p class="admin-v1-crumb">Katalog / Pratinjau</p><h1>Pratinjau draft {{ $plan->code }}</h1><p>Pratinjau ini tidak mengubah versi published atau menyimpan draft.</p></div></div>
<section class="admin-v1-panel"><p class="pkg-hint">Draf yang sedang ditinjau</p><div class="pkg-preview-offer"><div><h2>{{ $title }}</h2><p>{{ $summary }}</p><ul class="pkg-benefits">@foreach($benefits as $benefit)<li>{{ $benefit }}</li>@endforeach</ul></div>
  @if($terms ?? null)<div><p class="pkg-offer-price">Rp{{ number_format($terms['price_idr'],0,',','.') }} · {{ $terms['duration_days'] ? $terms['duration_days'].' hari' : 'Tanpa batas waktu' }}</p><p>Hak khusus: {{ count($terms['qq_ids']) }} QQ · {{ count($terms['cat_ids']) }} CAT · {{ count($terms['class_ids'] ?? []) }} Kelas</p><p>Penjualan OFF</p></div>@endif</div>
  <p class="pkg-hint">Saat ini terbit: {{ $published?->title ?? 'Belum ada' }}. Kembali ke halaman pengelolaan untuk menyimpan dan menerbitkan.</p>
  <x-sg.button variant="secondary" :href="\App\Support\PublicReference::url('admin.packages.show', $plan)">Kembali</x-sg.button>
</section>
@endsection
