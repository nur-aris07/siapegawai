<section class="pkg-content-picker" data-pkg-picker>
  <div class="pkg-picker-heading"><h4>{{ $label }}</h4><span data-picker-count role="status">{{ count($selected) }} dipilih</span></div>
  <div data-picker-tools hidden class="pkg-picker-tools">
    <label>Cari {{ $label }}<input type="search" data-picker-search placeholder="Judul atau kode" maxlength="100"></label>
    <label class="pkg-check"><input type="checkbox" data-picker-selected> Hanya terpilih</label>
  </div>
  <div class="pkg-picker-list">
  @forelse($options as $edition)
    <label class="pkg-check pkg-picker-option" data-picker-option><input type="checkbox" name="{{ $name }}[]" value="{{ \App\Support\PublicReference::value($edition) }}" @checked(in_array((int)$edition->id,$selected,true))><span>{{ $kind==='qq' ? $edition->currentVersion->title : ($kind==='cat' ? $edition->name : $edition->title) }} @if($kind!=='class')<small>{{ $edition->code }}</small>@endif</span></label>
  @empty<p>Belum ada konten yang dapat dipilih.</p>@endforelse
  </div>
  <p data-picker-empty hidden>Tidak ada hasil yang cocok.</p>
  <div class="pkg-picker-pager" data-picker-pager hidden><x-sg.button variant="secondary" :compact="true" type="button" data-picker-prev>Sebelumnya</x-sg.button><span data-picker-range></span><x-sg.button variant="secondary" :compact="true" type="button" data-picker-next>Berikutnya</x-sg.button></div>
</section>
