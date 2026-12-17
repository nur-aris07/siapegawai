<div class="admin-v1-heading"><div><p class="admin-v1-crumb">Program Belajar / <a href="{{ route('admin.classes.index') }}">Kelas</a></p><h1>{{ $learningClass->title }}</h1><p>Kelola materi, latihan, akses, dan pengaturan kelas.</p></div></div>
<nav class="f5-context-tabs" aria-label="Pekerjaan kelas">
@foreach(['materials'=>'Materi & Bab','practices'=>'Latihan Kelas','access'=>'Peserta & Akses','monitoring'=>'Monitoring','settings'=>'Pengaturan'] as $key=>$label)
<a href="{{ $key==='practices' ? \App\Support\PublicReference::url('admin.class-practices.index',$learningClass) : ($key==='monitoring' ? \App\Support\PublicReference::url('admin.classes.monitoring.index',$learningClass) : \App\Support\PublicReference::url('admin.classes.edit',[$learningClass,'tab'=>$key])) }}" @if($activeClassTab===$key) aria-current="page" @endif>{{ $label }}</a>
@endforeach
</nav>
