@extends('layouts.public')
@section('title',$document['title'])
@section('content')
<section class="task-heading"><div class="container"><div class="breadcrumbs"><a href="{{ route('home') }}">Beranda</a> / {{ $document['title'] }}</div><h1>{{ $document['title'] }}</h1><p>Siapegawai{{ $document['status'] === 'draft' ? '' : ' · Versi '.$document['version'] }}</p></div></section>
<section class="task-body"><div class="container"><article class="information-article public-policy" data-public-policy>
<div class="public-policy-status">
@if($document['status']==='draft')
<div class="account-alert account-alert-danger" role="status"><strong>Belum disahkan</strong><p>Dokumen ini dapat dibaca sebagai informasi publik, tetapi belum berlaku sebagai kebijakan resmi. Fakta operasional dan penelaahan legal masih diperlukan.</p></div>
@else
<p><strong>{{ $document['status']==='effective' ? (app(\App\Services\PublicPolicyService::class)->currentPair() ? 'Versi berlaku' : 'Versi disiapkan — belum diaktifkan') : 'Versi terdahulu' }}</strong> · Tanggal berlaku {{ $document['effective_at'] }}</p>
@endif
</div>
<nav class="public-policy-toc" aria-label="Daftar isi dokumen"><h2>Daftar isi</h2><ol>@foreach($document['sections'] as $section)<li><a href="#bagian-{{ $loop->iteration }}">{{ $section['heading'] }}</a></li>@endforeach</ol></nav>
<div class="public-policy-content">
@foreach($document['sections'] as $section)<section id="bagian-{{ $loop->iteration }}"><h2>{{ $loop->iteration }}. {{ $section['heading'] }}</h2>@foreach($section['paragraphs'] as $paragraph)<p>{{ $paragraph }}</p>@endforeach</section>@endforeach
@if($history)<section><h2>Riwayat versi</h2><ul>@foreach($history as $old)<li><a href="{{ route($kind==='privacy'?'page.privasi':'page.syarat-layanan',['version'=>$old['version']]) }}">{{ $old['version'] }} · {{ $old['effective_at'] }}</a></li>@endforeach</ul></section>@endif
<p class="public-editorial-actions"><a class="text-link" href="{{ route($kind==='privacy'?'page.privasi':'page.syarat-layanan') }}">Lihat dokumen terkini</a><a class="text-link" href="{{ route('page.kontak') }}">Kontak dan bantuan <svg class="icon icon-small" aria-hidden="true"><use href="#ic-arrow-right"></use></svg></a></p>
</div>
</article></div></section>
@endsection
