<form class="admin-v1-action-form" method="POST" action="{{ route('admin.administrators.store') }}">
@csrf
@if($inDialog)<input type="hidden" name="_f5_dialog" value="create-administrator">@endif
@include('components.form-errors')
<label class="admin-v1-field">Nama lengkap<input name="name" autocomplete="name" required minlength="2" maxlength="120" value="{{ old('name') }}"></label>
<label class="admin-v1-field">Email<input name="email" type="email" autocomplete="off" required maxlength="255" value="{{ old('email') }}"></label>
<p>Role: <strong>Admin operasional</strong> (tidak dapat diubah).</p>
@include('admin.administrators.critical-fields')
<div class="administrator-actions"><x-sg.button variant="primary" type="submit">Buat undangan</x-sg.button>
@if($inDialog)<x-sg.button variant="secondary" type="button" data-f5-dialog-close>Batal</x-sg.button>@else<x-sg.button variant="secondary" :href="route('admin.administrators.index')">Batal</x-sg.button>@endif
</div>
</form>
