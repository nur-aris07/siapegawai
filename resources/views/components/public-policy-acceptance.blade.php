@php
    $policyService = app(\App\Services\PublicPolicyService::class);
    $policyPair = $policyService->currentPair();
@endphp
@if($policyPair && $policyService->ready())
    <input type="hidden" name="policy_binding" value="{{ $policyService->binding($policyPair) }}">
    <p class="small" data-policy-notice>Informasi tentang pemrosesan data tersedia pada <a href="{{ route('page.privasi',['version'=>$policyPair['privacy']['version']]) }}" target="_blank" rel="noopener noreferrer">Kebijakan Privasi</a> (versi {{ $policyPair['privacy']['version'] }}). Pemberitahuan ini terpisah dari penerimaan ketentuan layanan.</p>
    <label class="check-line"><input type="checkbox" name="consent" value="1" required><span>Saya menerima <a href="{{ route('page.syarat-layanan',['version'=>$policyPair['terms']['version']]) }}" target="_blank" rel="noopener noreferrer">Syarat Layanan</a> (versi {{ $policyPair['terms']['version'] }}).</span></label>
@else
    <p role="alert">Dokumen kebijakan belum tersedia. Pendaftaran atau aktivasi belum dapat dilanjutkan.</p>
@endif
