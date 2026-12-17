<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\MemberPlan;
use App\Models\PackageUpgradeRequest;
use App\Services\PackageUpgradeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PackageUpgradeController extends Controller
{
    public function index(Request $request): mixed
    {
        $requests=PackageUpgradeRequest::query()->where('user_id',$request->user()->id)
            ->with(['sourcePlan','targetVersion'])->latest('id')->paginate(15);
        return view('member.packages.history',compact('requests'));
    }

    public function store(Request $request, MemberPlan $plan, PackageUpgradeService $service): RedirectResponse
    {
        $request->validate(['confirmed' => ['required','accepted']]);
        $upgrade = $service->request($request->user(), $plan);
        return \App\Support\PublicReference::redirect('member.packages.request', $upgrade)
            ->with('success',$upgrade->quote_terms ? 'Quote QA tercatat. Tidak ada pembayaran; tunggu verifikasi admin QA.' : 'Pengajuan tercatat. Lanjutkan komunikasi dengan admin secara manual.');
    }

    public function show(Request $request, PackageUpgradeRequest $upgrade, PackageUpgradeService $service): mixed
    {
        abort_unless($upgrade->user_id === $request->user()->id, 404);
        return view('member.packages.request', ['upgrade' => $upgrade->load(['sourcePlan','targetPlan','targetVersion']),
            'whatsappUrl' => $service->whatsappUrl($upgrade), 'whatsappMessage'=>$service->whatsappMessage($upgrade)]);
    }
    public function receipt(Request $request, PackageUpgradeRequest $upgrade): mixed
    {
        abort_unless($upgrade->user_id === $request->user()->id && app(\App\Services\MemberEntitlementService::class)->enabled() && $upgrade->status==='completed' && is_array($upgrade->payment_confirmation) && ($upgrade->payment_confirmation['qa']??false)===true,404);
        return response(\App\Support\PaymentConfirmationPdf::render($upgrade->payment_confirmation),200)
            ->header('Content-Type','application/pdf')
            ->header('Content-Disposition','attachment; filename="'.\App\Support\PaymentConfirmationPdf::filename($upgrade->payment_confirmation).'"')
            ->header('X-Content-Type-Options','nosniff')
            ->header('Cache-Control','private, no-store');
    }
}
