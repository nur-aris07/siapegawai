<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0B1B40">
    @php
        $site = app(\App\Services\PublicSiteSettings::class)->publicChannelValues();
        $seo = app(\App\Services\PublicSeo::class)->pageData(request());
        $assessmentFocus = trim($__env->yieldContent('assessment-focus')) === '1';
    @endphp
    <title>{{ $seo['title'] }}</title>
    <meta name="description" content="{{ $seo['description'] }}">
    <meta name="robots" content="{{ $seo['robots'] }}">
    @if($seo['canonical'])
    <link rel="canonical" href="{{ $seo['canonical'] }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ $site['site_name'] }}">
    <meta property="og:locale" content="id_ID">
    <meta property="og:title" content="{{ $seo['title'] }}">
    <meta property="og:description" content="{{ $seo['description'] }}">
    <meta property="og:url" content="{{ $seo['canonical'] }}">
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="{{ $seo['title'] }}">
    <meta name="twitter:description" content="{{ $seo['description'] }}">
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
@if(request()->routeIs('page.paket'))@vite(['resources/css/pkg-catalog.css'])@endif
</head>
<body class="shell-public sg-shell-public{{ $assessmentFocus ? ' f5-assessment-focus' : '' }}">
<a class="skip-link" href="#main">Langsung ke konten</a>
@unless($assessmentFocus)
<div class="utility"><div class="container utility-inner"><span>SIAPEGAWAI <span class="utility-dot"></span> SIAP JADI PEGAWAI</span><span>Layanan belajar CPNS independen · tidak terafiliasi dengan BKN</span></div></div>
<header class="site-header"><div class="container header-inner">
    <a class="brand" href="{{ route('home') }}" aria-label="{{ $site['site_name'] }}, kembali ke beranda"><img src="{{ asset('assets/brand/logo-accent.svg') }}" alt="Siapegawai" width="184" height="44"></a>
    @php
        $accountUser = auth()->user();
        [$accountUrl, $accountLabel] = match (true) {
            $accountUser === null => [route('login'), 'Masuk'],
            $accountUser->isAdmin() => [route('admin.dashboard'), 'Panel admin'],
            $accountUser->status === 'active' => [route('dashboard'), 'Dashboard peserta'],
            default => [route('registration.status'), 'Status aktivasi'],
        };
    @endphp
    <nav class="site-nav" id="main-nav" aria-label="Navigasi utama">
        <a href="{{ route('home') }}" @class(['active'=>request()->routeIs('home')]) @if(request()->routeIs('home')) aria-current="page" @endif>Beranda</a>
        <a href="{{ route('practice.intro') }}" @class(['active'=>request()->routeIs('practice.*')]) @if(request()->routeIs('practice.intro')) aria-current="page" @elseif(request()->routeIs('practice.*')) data-current-section @endif>Latihan SKD</a>
        <a href="{{ route('questions.index') }}" @class(['active'=>request()->routeIs('questions.*')]) @if(request()->routeIs('questions.index')) aria-current="page" @elseif(request()->routeIs('questions.*')) data-current-section @endif>Bank soal</a>
        <a href="{{ route('page.kelas') }}" @class(['active'=>request()->routeIs('page.kelas')]) @if(request()->routeIs('page.kelas')) aria-current="page" @endif>Kelas</a>
        <a href="{{ route('page.paket') }}" @class(['active'=>request()->routeIs('page.paket')]) @if(request()->routeIs('page.paket')) aria-current="page" @endif>Paket</a>
        <a class="f5-mobile-account" href="{{ $accountUrl }}">{{ $accountLabel }}</a>
    </nav>
    <div class="header-right">
        <a class="progress-link" href="{{ $accountUrl }}">{{ $accountLabel }}</a>
        <button class="menu-toggle" id="menu-toggle" type="button" aria-label="Buka menu navigasi" aria-controls="main-nav" aria-expanded="false"><svg class="icon" aria-hidden="true"><use href="#ic-menu-2"></use></svg></button>
    </div>
</div></header>
@endunless
<main id="main" tabindex="-1">@yield('content')</main>
@unless($assessmentFocus)
<footer class="site-footer"><div class="container footer-main public-footer-grid">
    <div class="footer-about"><img src="{{ asset('assets/brand/logo-white.svg') }}" alt="Siapegawai" width="178" height="42"><p>Ruang belajar persiapan CPNS independen</p><p class="public-footer-signature">Siap Jadi Pegawai</p>@php($footerSocial=array_filter(['instagram'=>$site['social_instagram'],'youtube'=>$site['social_youtube'],'tiktok'=>$site['social_tiktok']]))
    @if($footerSocial)<div class="public-footer-social" aria-label="Media sosial resmi">@foreach($footerSocial as $platform=>$url)<a href="{{ $url }}" target="_blank" rel="noopener noreferrer" aria-label="{{ ['instagram'=>'Instagram','youtube'=>'YouTube','tiktok'=>'TikTok'][$platform] }} resmi Siapegawai"><svg class="icon" aria-hidden="true"><use href="#ic-brand-{{ $platform }}"></use></svg></a>@endforeach</div>@endif</div>
    <div class="footer-links"><span class="footer-label">Jelajahi</span><a href="{{ route('home') }}">Beranda</a><a href="{{ route('practice.intro') }}">Latihan SKD</a><a href="{{ route('questions.index') }}">Bank soal</a><a href="{{ route('page.kelas') }}">Rencana kelas</a><a href="{{ route('page.paket') }}">Pilihan paket</a></div>
    <div class="footer-links"><span class="footer-label">Informasi &amp; bantuan</span><a href="{{ route('page.tentang') }}">Tentang kami</a><a href="{{ route('page.kontak') }}">Kontak</a><a href="{{ route('page.kontak') }}#faq">Pertanyaan umum</a>
    @include('support.whatsapp-link',['waUrl'=>$site['official_whatsapp_number']?app(\App\Services\WhatsAppLinkService::class)->supportUrl():null,'waLabel'=>'WhatsApp resmi'])
    @if($site['support_email'])<a href="mailto:{{ $site['support_email'] }}">{{ $site['support_email'] }}</a>@endif
    @if($site['support_url'])<a href="{{ $site['support_url'] }}" target="_blank" rel="noopener noreferrer">Kanal bantuan</a>@endif</div>
    <div class="footer-links"><span class="footer-label">Legal</span><a href="{{ route('page.privasi') }}">Kebijakan privasi</a><a href="{{ route('page.syarat-layanan') }}">Syarat layanan</a>
</div>
    <div class="footer-note public-footer-note"><p>Materi dan bobot penilaian merupakan contoh internal, bukan simulasi resmi BKN. Siapegawai tidak berafiliasi dengan instansi pemerintah dan tidak menjanjikan kelulusan.</p></div>
</div><div class="container footer-bottom"><span>© {{ date('Y') }} {{ $site['site_name'] }} · Edukasi independen</span><span>{{ $site['footer_note'] }}</span></div></footer>
@endunless
@include('components.icon-sprite')
@include('components.toast-region')
</body>
</html>
