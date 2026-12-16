<div class="table-scroll f5-pinned-table" tabindex="0" role="region" aria-label="Daftar versi soal yang dikunci"><table class="data-table admin-v1-table"><thead><tr><th scope="col">No.</th><th scope="col">Kode / versi</th><th scope="col">Ringkasan soal</th></tr></thead><tbody>
@forelse($selected as $i=>$row)<tr><td>{{ $i+1 }}</td><td><strong>{{ $row['code'] }}</strong><small>{{ $row['subject'] }} · v{{ $row['version'] }}</small></td><td>{{ $row['summary'] }}</td></tr>@empty<tr><td colspan="3">Belum ada soal.</td></tr>@endforelse
</tbody></table></div>
