@extends('layouts.workspace')
@section('title','Tryout saya')
@section('content')
<div class="workspace-heading"><div><span class="workspace-label">TRYOUT ANGGOTA</span><h1>Tryout saya</h1><p>Selesaikan soal dalam batas waktu yang disediakan. Jawaban dan hasil tersimpan di akun Anda.</p></div></div>
@include('components.form-errors')
<p class="member-history-entry"><x-sg.action-link class="text-link" :href="route('member.tryouts.history')">Lihat semua hasil dan progres tryout →</x-sg.action-link></p>
@if($active->total()>0)
<x-member.active-session-band heading-id="catalog-active-title" section-id="catalog-active">
    @foreach($active as $attempt)
        <x-member.active-session-row :title="$attempt->package?->name ?? 'Tryout'" :meta="'Percobaan '.$attempt->attempt_number.' · '.$attempt->total_questions.' soal'" :href="\App\Support\PublicReference::url('member.tryouts.take',$attempt)" />
    @endforeach
    @include('member.partials.pagination',['paginator'=>$active,'paginationAnchor'=>'#catalog-active','paginationLabel'=>'Halaman sesi aktif'])
</x-member.active-session-band>
@endif
@include('member.partials.catalog-groups',['catalogRow'=>'member.tryouts.catalog-row'])
@if($catalogAvailable->total()+$catalogLocked->total()===0 && $catalogTerm==='')<p><x-sg.action-link class="text-link" :href="route('practice.intro')">Coba demo SKD →</x-sg.action-link></p>@endif
<p class="member-disclaimer">Skor saat ini dihitung dari jumlah jawaban benar (1 poin tiap soal). Bukan penilaian CAT resmi BKN. Aturan TWK/TIU/TKP khusus akan disusun pada tahap berikutnya.</p>
@endsection
