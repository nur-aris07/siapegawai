@if(app(\App\Services\MemberEntitlementService::class)->enabled())
<label class="admin-v1-field">Klasifikasi akses
<select name="entitlement_access">
<option value="general" @selected(old('entitlement_access','general')==='general')>Umum (default)</option>
<option value="package" @selected(old('entitlement_access')==='package')>Khusus paket</option>
@if($kind==='class')<option value="enrollment" @selected(old('entitlement_access')==='enrollment')>Enrollment manual</option>@endif
</select></label>
<p>Umum mengikuti kuota/aturan penggunaan. Khusus perlu hak paket. @if($kind==='class')Kapasitas hanya untuk enrollment manual; draft tetap tidak dapat diakses peserta.@endif</p>
@endif
