@extends('layouts.admin')
@section('title','Administrator')
@section('content')
<div class="admin-v1-heading"><div><p class="admin-v1-crumb">Manajemen pengguna / Administrator</p><h1>Administrator</h1><p>Kelola akun admin operasional. Seluruh superadmin dilindungi.</p></div><x-sg.button variant="primary" :href="route('admin.administrators.create')" data-f5-dialog-open="create-administrator">+ Tambah administrator</x-sg.button></div>
<section class="admin-v1-panel administrator-table" data-administrator-table="list" data-url="{{ route('admin.administrators.index') }}">
<div class="admin-v1-filters"><label class="admin-v1-field">Nama atau email<input type="search" data-table-search maxlength="120"></label><label class="admin-v1-field">Role<select data-table-filter="role"><option value="">Semua role</option><option value="superadmin">Superadmin</option><option value="operational_admin">Admin operasional</option></select></label><label class="admin-v1-field">Status<select data-table-filter="status"><option value="">Semua status</option>@foreach(['pending'=>'Belum aktif','active'=>'Aktif','suspended'=>'Ditangguhkan','rejected'=>'Ditolak'] as $key=>$label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select></label></div>
@include('admin.administrators.table',['headers'=>['Nama','Email','Role','Status','Dibuat (WIB)','Aksi']])
<noscript><p>Aktifkan JavaScript untuk pencarian dan pagination.</p><ul>@foreach($accounts as $account)<li><a href="{{ \App\Support\PublicReference::url('admin.administrators.show',$account) }}">{{ $account->name }}</a></li>@endforeach</ul>{{ $accounts->links() }}</noscript>
</section>
<dialog class="f5-dialog" id="create-administrator" aria-labelledby="create-administrator-title" @if($errors->any() && old('_f5_dialog')==='create-administrator') data-f5-reopen @endif>
<div class="f5-dialog-head"><h2 id="create-administrator-title">Tambah administrator</h2></div>
@include('admin.administrators.create-form',['inDialog'=>true])
</dialog>
@endsection
