<div class="pkg-access-period" data-pkg-access-period="{{ $upgrade->status }}">
    @if($upgrade->status === 'completed')
        @if(!empty($upgrade->payment_confirmation['access_starts_at']) && !empty($upgrade->payment_confirmation['access_ends_at']))
            <dl class="pkg-request-facts">
                <div><dt>Paket mulai aktif</dt><dd>{{ \Illuminate\Support\Carbon::parse($upgrade->payment_confirmation['access_starts_at'])->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</dd></div>
                <div><dt>Masa akses awal berakhir</dt><dd>{{ \Illuminate\Support\Carbon::parse($upgrade->payment_confirmation['access_ends_at'])->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</dd></div>
            </dl>
            <p class="pkg-policy-note">Periode saat pengajuan disetujui. Status akses saat ini mengikuti hak paket aktif.</p>
        @else
            <p>Pengajuan telah disetujui. Periode aktivasi awal tidak tercatat pada konfirmasi lama ini.</p>
        @endif
    @elseif($upgrade->status === 'pending')
        <p><strong>Paket belum aktif.</strong> Masa akses {{ $upgrade->quote_terms['duration_days'] }} hari dimulai setelah admin menyetujui pengajuan. Tanggal berakhir belum ditetapkan.</p>
    @else
        <p><strong>Paket tidak diaktifkan melalui pengajuan ini.</strong></p>
    @endif
</div>
