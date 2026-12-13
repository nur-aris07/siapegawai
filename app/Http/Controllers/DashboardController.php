<?php

namespace App\Http\Controllers;

use App\Models\RegistrationRequest;
use App\Models\Question;
use App\Models\TryoutPackage;
use App\Models\TryoutAttempt;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function participant(Request $request): View
    {
        if (config('pilot.mode')) return view('pilot.dashboard');
        $entitlement = app(\App\Services\MemberEntitlementService::class);
        $scope = $entitlement->scope($request->user());
        $membership = $scope !== null ? app(\App\Services\MemberPlanService::class)->current($request->user()) : null;
        if ($membership && $membership['active_membership']?->entitlement_version_id) {
            $membership['version'] = \App\Models\MemberPlanVersion::query()->find($membership['active_membership']->entitlement_version_id);
        }
        $tryouts = TryoutPackage::query()->where('status','published');
        if ($scope !== null) $tryouts->where(fn($q)=>$q->where('entitlement_access','general')->orWhere(fn($p)=>$p->where('entitlement_access','package')->whereIn('id',$scope['cat_ids'] ?? [])));
        $latestRequest=\App\Models\PackageUpgradeRequest::query()->where('user_id',$request->user()->id)->with('targetVersion')->latest('id')->first();
        $pendingCount=\App\Models\PackageUpgradeRequest::query()->where('user_id',$request->user()->id)->where('status','pending')->count();
        return view('dashboard.index', ['user' => $request->user(), 'availableTryouts' => $tryouts->count(), 'memberAttempts' => TryoutAttempt::query()->where('user_id',$request->user()->id)->count(), 'entitlementScope'=>$scope,'membership'=>$membership,'latestRequest'=>$latestRequest,'pendingCount'=>$pendingCount]);
    }
    public function admin(Request $request): View
    {
        return view('dashboard.admin', [
            'pendingPackageCount' => $request->user()->role === 'superadmin' ? \App\Models\PackageUpgradeRequest::query()->where('status','pending')->count() : null,
            'pendingCount' => RegistrationRequest::query()->where('status', 'pending')->count(),
            'draftQuestions' => Question::query()->where('status', 'draft')->count(),
            'publishedQuestions' => Question::query()->where('status', 'published')->count(),
        ]);
    }
}
