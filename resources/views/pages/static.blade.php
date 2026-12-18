@extends('layouts.public')
@php
$publicContent = app(\App\Services\PublicContentService::class);
$contactCopy = $publicContent->rows('contact')[0];
$contents = [
 'tentang'=>['Tentang Siapegawai','Belajar lebih terarah, persiapan lebih matang.'],
 'kontak'=>[$contactCopy['heading'],$contactCopy['paragraphs'][0]],
];
@endphp
@section('title', in_array($page,['kelas','paket'],true) ? ($page==='kelas'?'Rencana Kelas':'Paket') : $contents[$page][0])
@section('content')
@if($page === 'kelas')
<section class="task-heading"><div class="container"><div class="breadcrumbs"><a href="{{ route('home') }}">Beranda</a><svg class="icon icon-small" aria-hidden="true"><use href="#ic-chevron-right"></use></svg> Kelas</div><h1>Rencana kelas SKD &amp; SKB</h1><p>Program kelas masih dalam perencanaan. Belum ada jadwal, pengajar, atau pendaftaran yang dibuka.</p></div></section>
<section class="task-body"><div class="container"><div class="class-rows compact"><article class="class-row"><div class="course-code">SKD</div><div><h2>Fondasi TWK, TIU, TKP</h2><p>Untuk calon peserta yang ingin menguasai materi dasar dan berlatih mengelola waktu pengerjaan.</p></div><div><h3>Rencana silabus</h3><ul><li>Pengetahuan kebangsaan dan latihan kontekstual</li><li>Penalaran verbal dan numerik</li><li>Studi kasus pelayanan publik</li><li>Evaluasi latihan dan tanya jawab</li></ul></div></article><article class="class-row"><div class="course-code">SKB</div><div><h2>Pendalaman sesuai formasi</h2><p>Jalur SKB memerlukan penyusunan materi menurut jabatan yang akan dilamar, bukan satu paket untuk seluruh peserta.</p></div><div><h3>Contoh arah materi</h3><ul><li>Pemetaan kompetensi jabatan</li><li>Konsep teknis sesuai bidang</li><li>Kasus praktik dan pembahasan</li><li>Evaluasi bersama pendamping</li></ul></div></article></div><div class="class-bottom"><div><h2>Status program</h2><p>Silabus di atas masih draf. Ketersediaan kelas, format pembelajaran, pengajar, dan jadwal akan diumumkan setelah konfirmasi tim. Untuk sekarang, latihan gratis dan bank soal contoh sudah bisa digunakan.</p><a class="text-link" href="{{ route('practice.intro') }}">Coba latihan yang tersedia <svg class="icon icon-small" aria-hidden="true"><use href="#ic-arrow-right"></use></svg></a></div><img src="{{ asset('assets/brand/group-white.webp') }}" width="1160" height="689" alt="Nara, Bima, dan Laras mengenakan seragam putih ASN" loading="lazy"></div></div></section>
@else
<section class="task-heading"><div class="container"><div class="breadcrumbs"><a href="{{ route('home') }}">Beranda</a><svg class="icon icon-small" aria-hidden="true"><use href="#ic-chevron-right"></use></svg> {{ $contents[$page][0] }}</div><h1>{{ $contents[$page][0] }}</h1><p>{{ $contents[$page][1] }}</p></div></section>
<section class="task-body"><div class="container"><article @class(['information-article','public-information','public-contact'=>$page==='kontak','public-about'=>$page==='tentang'])>
@if($page==='tentang')
@foreach($publicContent->rows('about') as $section)
@if($section['visible'])<h2>{{ $section['heading'] }}</h2>
@foreach($section['paragraphs'] as $paragraph)<p>{{ $paragraph }}</p>@endforeach
@endif
@endforeach
<p class="public-editorial-actions"><a class="text-link" href="{{ route('practice.intro') }}">Coba latihan SKD <svg class="icon icon-small" aria-hidden="true"><use href="#ic-arrow-right"></use></svg></a><a class="text-link" href="{{ route('questions.index') }}">Jelajahi bank soal <svg class="icon icon-small" aria-hidden="true"><use href="#ic-arrow-right"></use></svg></a><a class="text-link" href="{{ route('page.kontak') }}">Kontak dan bantuan <svg class="icon icon-small" aria-hidden="true"><use href="#ic-arrow-right"></use></svg></a></p>
@include('pages.public-channels',['contactCompact'=>true])
@elseif($page==='kontak')
<div class="public-contact-channels">
<h2>Kanal bantuan</h2>
<p>{{ $contactCopy['paragraphs'][1] ?? '' }}</p>
@include('pages.public-channels',['contactCompact'=>false])
@if(app(\App\Services\SupportAvailability::class)->participant(auth()->user()))<p><a class="text-link" href="{{ route('member.feedback.index') }}">Bantuan &amp; Feedback</a> — sampaikan masukan atau kendala dari akun peserta.</p>@endif
<aside class="public-contact-safety" aria-label="Keamanan data"><strong>Jaga keamanan data pribadi</strong><p>Jangan mengirim password, OTP, NIK, bukti transaksi atau data sensitif melalui kanal bantuan.</p></aside>
</div>
<section id="faq" data-public-faq><h2>Pertanyaan umum</h2>
@forelse(array_filter($publicContent->rows('faq'),fn($item)=>$item['visible']) as $item)
<details><summary>{{ $item['heading'] }} <svg class="icon icon-small public-faq-chevron" aria-hidden="true"><use href="#ic-chevron-down"></use></svg></summary>@foreach($item['paragraphs'] as $paragraph)<p>{{ $paragraph }}</p>@endforeach
@switch($item['heading'])
@case('Bagaimana cara memulai belajar?')<p class="public-editorial-actions"><a href="{{ route('practice.intro') }}">Coba latihan SKD</a><a href="{{ route('questions.index') }}">Jelajahi bank soal</a></p>@break
@case('Bagaimana jika saya lupa password?')<p><a href="{{ route('password.request') }}">Pemulihan password</a></p>@break
@case('Apakah kelas dan paket belajar sudah tersedia?')<p class="public-editorial-actions"><a href="{{ route('page.kelas') }}">Halaman kelas</a><a href="{{ route('page.paket') }}">Halaman paket</a></p>@break
@endswitch</details>
@empty<p>Belum ada pertanyaan umum yang ditampilkan.</p>@endforelse
</section>
@endif
</article></div></section>
@endif
@endsection
