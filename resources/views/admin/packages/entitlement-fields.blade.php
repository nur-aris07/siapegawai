@php
  $terms = $draft->entitlement_terms ?? ['price_idr'=>$plan->code === 'PEJUANG' ? 0 : 19000,'duration_days'=>$plan->code === 'PEJUANG' ? 0 : 30,'qq_ids'=>[],'cat_ids'=>[]];
  $selectedQq = is_array(old('qq_ids',old('entitlement_picker_present') ? [] : ($terms['qq_ids']))) ? array_map('intval',old('qq_ids',old('entitlement_picker_present') ? [] : ($terms['qq_ids']))) : [];
  $selectedCat = is_array(old('cat_ids',old('entitlement_picker_present') ? [] : ($terms['cat_ids']))) ? array_map('intval',old('cat_ids',old('entitlement_picker_present') ? [] : ($terms['cat_ids']))) : [];
  $selectedClass = is_array(old('class_ids',old('entitlement_picker_present') ? [] : ($terms['class_ids'] ?? []))) ? array_map('intval',old('class_ids',old('entitlement_picker_present') ? [] : ($terms['class_ids'] ?? []))) : [];
  $qqOptions = \App\Models\QuickQuiz::query()->where('status','published')->whereHas('currentVersion',fn($q)=>$q->where('status','published'))->where(fn($q)=>$q->where('entitlement_access','package')->orWhereIn('id',$selectedQq))->with('currentVersion')->orderBy('id')->get();
  $catOptions = \App\Models\TryoutPackage::query()->where('status','published')->where(fn($q)=>$q->where('entitlement_access','package')->orWhereIn('id',$selectedCat))->orderBy('id')->get();
  $classOptions = \App\Models\LearningClass::query()->where('status','open')->whereNull('capacity')->where(fn($q)=>$q->where('entitlement_access','package')->orWhereIn('id',$selectedClass))->orderBy('id')->get();
@endphp
<fieldset class="pkg-detail-copy pkg-entitlement-fields">
  <legend>Hak akses paket (QA terisolasi)</legend>
  <p class="pkg-detail-note">Penjualan OFF. Simpan draft dan periksa versi tersimpan sebelum menerbitkan. Konten umum otomatis tersedia bagi peserta aktif sesuai kuota/batas percobaan. Pilih konten khusus yang termasuk paket ini. <x-sg.action-link :arrow="true" :href="\App\Support\PublicReference::url('admin.learning.content-access')" class="text-link">Atur klasifikasi konten</x-sg.action-link></p>
  <input type="hidden" name="entitlement_picker_present" value="1">
  <div class="pkg-term-grid">
  <label for="pkg-price">Harga (Rp)<input id="pkg-price" name="price_idr" type="number" min="0" max="100000000" required value="{{ old('price_idr',$terms['price_idr']) }}"></label>
  <label for="pkg-duration">Durasi (hari; 0 = tanpa batas)<input id="pkg-duration" name="duration_days" type="number" min="0" max="365" required value="{{ old('duration_days',$terms['duration_days']) }}"></label>
  </div>
  <div class="pkg-content-grid">
  @include('admin.packages.content-picker',['label'=>'Quiz Kilat','name'=>'qq_ids','options'=>$qqOptions,'selected'=>$selectedQq,'kind'=>'qq'])
  @include('admin.packages.content-picker',['label'=>'CAT / Tryout','name'=>'cat_ids','options'=>$catOptions,'selected'=>$selectedCat,'kind'=>'cat'])
  @include('admin.packages.content-picker',['label'=>'Kelas khusus','name'=>'class_ids','options'=>$classOptions,'selected'=>$selectedClass,'kind'=>'class'])
  </div>
  <p class="pkg-hint">Rincian konten khusus dihasilkan dari pilihan hak akses. Konten umum tidak perlu dicentang.</p>
</fieldset>
