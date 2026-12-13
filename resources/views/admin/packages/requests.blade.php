@extends('layouts.admin')
@section('title','Pengajuan paket')
@section('content')
<div class="admin-v1-heading"><div><p class="admin-v1-crumb">Peserta & Registrasi / Pengajuan Paket</p><h1>Pengajuan perubahan paket</h1><p>Kelola keputusan dan riwayat pengajuan. Pembayaran tidak diproses di aplikasi; quote F3 hanya simulasi QA.</p></div></div>
<section class="admin-v1-panel pkg-admin-panel" data-pkg-request-table data-url="{{ route('admin.packages.requests') }}">
<div class="pkg-queue-summary">@foreach(['pending'=>'Menunggu verifikasi','completed'=>'Selesai','rejected'=>'Ditolak'] as $key=>$label)<a class="pkg-queue-stat" data-queue-status="{{ $key }}" @if($status===$key) aria-current="true" @endif href="{{ route('admin.packages.requests',['status'=>$key]) }}"><span>{{ $label }}</span><strong>{{ $counts[$key] ?? 0 }}</strong></a>@endforeach</div>
<h2>Daftar pengajuan</h2>
<form method="GET" class="pkg-admin-filters" id="pkg-request-filters" action="{{ route('admin.packages.requests') }}"><label>Cari pengajuan<input type="search" name="q" value="{{ $term }}" placeholder="Referensi, nama, email" maxlength="100"></label><label>Status<select name="status"><option value="">Semua status</option>@foreach(['pending'=>'Menunggu verifikasi','completed'=>'Selesai','rejected'=>'Ditolak'] as $key=>$label)<option value="{{ $key }}" @selected($status===$key)>{{ $label }}</option>@endforeach</select></label><button type="submit" class="button button-outline">Terapkan</button><a class="text-link" data-queue-reset href="{{ route('admin.packages.requests') }}">Reset</a></form>
<p id="pkg-request-message" role="status" aria-live="polite"></p>
<div class="table-responsive"><table class="data-table admin-v1-table pkg-admin-table pkg-queue-table"><thead><tr><th>Referensi / peserta</th><th>Paket tujuan</th><th>Harga quote</th><th>Status</th><th>Diajukan</th><th>Tindakan</th></tr></thead><tbody id="pkg-request-rows">
@forelse($requests as $upgrade)<tr><th scope="row">{{ $upgrade->reference }}<small>{{ $upgrade->participant->name }}</small></th><td>{{ $upgrade->targetVersion->title }}</td><td>{{ $upgrade->quote_terms ? 'Rp'.number_format($upgrade->quote_terms['price_idr'],0,',','.') : 'Manual' }}</td><td><span class="pkg-status pkg-status--{{ $upgrade->status }}">{{ match($upgrade->status){'pending'=>'Menunggu verifikasi','completed'=>'Selesai','rejected'=>'Ditolak',default=>'Tidak dikenal'} }}</span></td><td>{{ $upgrade->created_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</td><td><a class="pkg-manage-link" href="{{ route('admin.packages.requests',['request'=>$upgrade->id]) }}">{{ $upgrade->status==='pending' ? 'Periksa' : 'Rincian' }}</a></td></tr>
@empty<tr><td colspan="6">Tidak ada pengajuan.</td></tr>@endforelse
</tbody></table></div>
<div id="pkg-request-fallback">{{ $requests->links() }}</div><div class="pkg-admin-footer" id="pkg-request-pager" hidden><span id="pkg-request-count"></span><div><button type="button" id="pkg-request-prev">Sebelumnya</button><button type="button" id="pkg-request-next">Berikutnya</button></div></div>
</section>
@endsection
