<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use App\Models\MemberPlan;
use App\Models\PackageUpgradeRequest;
use App\Services\MemberPlanService;
use Illuminate\Support\Facades\Auth;

class PageController extends Controller
{
    public function about(): View { return $this->show('tentang'); }
    public function contact(): View { return $this->show('kontak'); }
    public function privacy(): View { return config('pilot.mode') ? view('pilot.legal',['document'=>'privacy']) : $this->policy('privacy'); }
    public function terms(): View { return config('pilot.mode') ? view('pilot.legal',['document'=>'terms']) : $this->policy('terms'); }
    private function policy(string $kind): View
    {
        $service=app(\App\Services\PublicPolicyService::class);
        $version=request()->query('version');
        $current=$service->document($kind);
        $display=$current ? app(\App\Services\PublicContentService::class)->draftDocument($kind,$current) : null;
        $document=$version===null || ($display && $version===$display['version']) ? $display : $service->document($kind,$version);
        abort_unless($document,404);
        return view('pages.policy',['document'=>$document,'history'=>$service->history($kind),'kind'=>$kind]);
    }
    public function classes(): View { return $this->show('kelas'); }
    public function packages(MemberPlanService $service): View
    {
        $f3Mode = app(\App\Services\MemberEntitlementService::class)->enabled();
        $catalog = MemberPlan::query()->with(['publishedVersion','quizQuotaPolicy'])
            ->whereNotNull('published_version_id')->where('is_archived', false)
            ->when($f3Mode,fn($q)=>$q->whereIn('code',['PEJUANG','FOKUS']))
            ->orderBy('tier')->orderBy('id')->get();
        $user = Auth::user();
        $active = $user && $user->role === 'participant' && $user->status === 'active';
        $membership = $active ? $service->current($user) : null;
        $current = $membership['plan'] ?? null;
        $currentTitle = $current?->publishedVersion?->title ?? $current?->name;
        if ($f3Mode && ($membership['active_membership'] ?? null)?->entitlement_version_id) {
            $currentTitle = \App\Models\MemberPlanVersion::query()->find($membership['active_membership']->entitlement_version_id)?->title ?? $currentTitle;
        }
        $pending = $active ? PackageUpgradeRequest::query()->where('user_id', $user->id)
            ->where('status', 'pending')->latest('id')->first() : null;
        return view('pages.packages', compact('catalog','current','pending','f3Mode','currentTitle'));
    }

    private function show(string $page): View
    {
        abort_unless(in_array($page, ['tentang', 'kontak', 'privasi', 'syarat-layanan', 'kelas', 'paket'], true), 404);
        return view('pages.static', compact('page'));
    }
}
