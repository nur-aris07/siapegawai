<?php

namespace App\Services;

use App\Models\AccessGrant;
use App\Models\AuditLog;
use App\Models\MemberPlan;
use App\Models\LearningClass;
use App\Models\ClassEnrollment;
use Illuminate\Database\Eloquent\Builder;
use App\Models\MemberPlanVersion;
use App\Models\PackageUpgradeRequest;
use App\Models\QuickQuiz;
use App\Models\TryoutPackage;
use App\Models\User;
use App\Support\IsolatedQaDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** F3: isolated engineering only, no production sales or migration of legacy rights. */
final class MemberEntitlementService
{
    public const BASIC = 'PEJUANG';
    public const FOCUS = 'FOKUS';

    public function enabled(): bool
    {
        if (!config('entitlement.qa_mode')) return false;
        $db = DB::connection()->getDatabaseName();
        abort_unless(app()->environment('testing') && !config('pilot.mode')
            && is_string($db) && preg_match('/^siapegawai_pilot_access_[a-f0-9]{12}_testing$/D', $db)
            && IsolatedQaDatabase::matchesConnection(), 503, 'Entitlement F3 hanya tersedia pada QA terisolasi.');
        return true;
    }

    public function managed(MemberPlan $plan): bool
    {
        return in_array($plan->code, [self::BASIC, self::FOCUS], true);
    }

    private function invalid(string $message): never
    {
        throw ValidationException::withMessages(['entitlement_terms' => $message]);
    }

    /** Immutable commercial terms, separate from editorial benefit copy and quota policies. */
    public function terms(MemberPlan $plan, array $data): array
    {
        abort_unless($this->enabled() && $this->managed($plan), 403);
        $basic = $plan->code === self::BASIC;
        $qq = array_values(array_unique(array_map('intval', $data['qq_ids'] ?? [])));
        $cat = array_values(array_unique(array_map('intval', $data['cat_ids'] ?? [])));
        $classes = array_values(array_unique(array_map('intval', $data['class_ids'] ?? [])));
        sort($qq); sort($cat); sort($classes);
        $price = (int) ($data['price_idr'] ?? -1);
        $days = (int) ($data['duration_days'] ?? -1);
        if ($basic ? ($price !== 0 || $days !== 0 || $plan->is_paid)
            : ($price < 1 || $days < 1 || !$plan->is_paid)) {
            $this->invalid('Dasar harus gratis tanpa batas waktu; Fokus memerlukan harga dan durasi positif.');
        }
        if (max(count($qq),count($cat),count($classes)) > 100 || $price > 100000000 || $days > 365) $this->invalid('Cakupan, harga atau durasi di luar batas.');
        if (QuickQuiz::query()->whereIn('id', $qq)->where('status','published')->whereHas('currentVersion', fn($q) => $q->where('status','published'))->count() !== count($qq)
            || TryoutPackage::query()->whereIn('id', $cat)->where('status','published')->count() !== count($cat)
            || LearningClass::query()->whereIn('id',$classes)->where('status','open')->whereNull('capacity')->whereIn('entitlement_access',['general','package'])->count() !== count($classes)) {
            $this->invalid('Pilih hanya edisi terbit yang masih tersedia.');
        }
        // No automatic quota setup or invented entitlement claims.
        $policy = $plan->quizQuotaPolicy;
        if (!$policy || $policy->scope !== 'plan' || $policy->status !== 'active'
            || ($policy->starts_at && $policy->starts_at->isFuture()) || ($policy->ends_at && !$policy->ends_at->isFuture())
            || (!$policy->unlimited && $policy->daily_limit === null) || ($policy->unlimited && $policy->daily_limit !== null)) {
            $this->invalid('Aktifkan kebijakan kuota QQ paket terlebih dahulu.');
        }
        return ['price_idr'=>$price,'duration_days'=>$days,'qq_ids'=>$qq,'cat_ids'=>$cat,'class_ids'=>$classes];
    }

    /** null = legacy behavior, [] = F3 fail closed. Legacy grants are not silently converted. */
    public function scope(User $user): ?array
    {
        if (!$this->enabled()) return null;
        $current = app(MemberPlanService::class)->current($user);
        $grant = $current['active_membership'];
        if ($grant && !$grant->entitlement_version_id) return null;
        if ($grant) {
            $version = MemberPlanVersion::query()->whereKey($grant->entitlement_version_id)
                ->where('member_plan_id', $current['plan']->id)->whereIn('status',['published','superseded'])->first();
            return $version?->entitlement_terms ?? [];
        }
        return $current['plan']->publishedVersion?->entitlement_terms ?? [];
    }

    /** Common resources do not need a per-package grant. Unknown classifications fail closed. */
    public function allows(?array $scope, string $kind, int $id, ?string $access = null): bool
    {
        if ($scope === null) return true; // Preserve legacy QQ/CAT entitlements.
        if ($access === null) {
            $model = match($kind) { 'qq'=>QuickQuiz::class, 'cat'=>TryoutPackage::class, default=>LearningClass::class };
            $access = $model::query()->whereKey($id)->value('entitlement_access');
        }
        return $access === 'general' || ($access === 'package' && in_array($id, $scope[$kind.'_ids'] ?? [], true));
    }

    public function assertStart(User $user, string $kind, int $id): void
    {
        abort_unless($this->allows($this->scope($user), $kind, $id), 403, 'Edisi tidak termasuk hak akses paket Anda.');
    }

    /** Explicit enrollment remains authoritative; revoked enrollment is never bypassed.
     * Automatic access is limited to open, unlimited-capacity classes explicitly classified by admin.
     */
    public function classQuery(User $user): Builder
    {
        $query = LearningClass::query();
        $enabled = $this->enabled();
        $scope = $enabled ? $this->scope($user) : null;
        return $query->where(function (Builder $q) use ($user,$enabled,$scope): void {
            $q->whereHas('enrollments', fn($e)=>$e->where('user_id',$user->id)->where('status','active'));
            if ($enabled && $user->role === 'participant' && $user->status === 'active') {
                $q->orWhere(function (Builder $auto) use ($user,$scope): void {
                    $auto->where('status','open')->whereNull('capacity')
                        ->whereDoesntHave('enrollments',fn($e)=>$e->where('user_id',$user->id))
                        ->where(function(Builder $allowed) use ($scope): void {
                            $allowed->where('entitlement_access','general');
                            if ($scope !== null) $allowed->orWhere(fn($p)=>$p->where('entitlement_access','package')->whereIn('id',$scope['class_ids'] ?? []));
                        });
                });
            }
        });
    }

    public function assertClassAccess(int $classId, int $userId, bool $lock = false): void
    {
        if (!$this->enabled()) {
            $query=ClassEnrollment::query()->where('class_id',$classId)->where('user_id',$userId);
            $record=$lock ? $query->lockForUpdate()->first() : $query->first();
            abort_unless($record?->status==='active',404);
            return;
        }
        $user=User::query()->findOrFail($userId);
        abort_unless($user->role==='participant' && $user->status==='active',404);
        if ($lock) {
            LearningClass::query()->whereKey($classId)->lockForUpdate()->firstOrFail();
            ClassEnrollment::query()->where('class_id',$classId)->where('user_id',$userId)->lockForUpdate()->first();
        }
        abort_unless($this->classQuery($user)->whereKey($classId)->exists(),404);
    }

    public function quote(MemberPlan $plan): array
    {
        abort_unless($this->enabled() && $plan->code === self::FOCUS && !$plan->is_archived && $plan->availability === 'planned',403);
        $version = $plan->publishedVersion;
        abort_unless($version && $version->status === 'published' && is_array($version->entitlement_terms),403);
        return $this->terms($plan,$version->entitlement_terms);
    }

    /** Called only under the existing request decision transaction and user-row mutex. */
    public function activate(User $actor, User $user, PackageUpgradeRequest $request): AccessGrant
    {
        abort_unless($this->enabled() && $actor->role === 'superadmin' && $actor->status === 'active'
            && $user->role === 'participant' && $user->status === 'active',403);
        $plan = MemberPlan::query()->lockForUpdate()->findOrFail($request->target_member_plan_id);
        $version = MemberPlanVersion::query()->whereKey($request->target_published_version_id)->where('member_plan_id',$plan->id)->firstOrFail();
        $current = app(MemberPlanService::class)->current($user,null,true);
        if ($current['active_membership'] || $current['plan']->code !== self::BASIC || $plan->code !== self::FOCUS
            || $plan->is_archived || $plan->availability !== 'planned' || !$request->quote_expires_at?->isFuture()
            || !is_array($request->quote_terms) || $version->entitlement_terms !== $request->quote_terms
            || !in_array($version->status,['published','superseded'],true)) {
            $this->invalid('Quote kedaluwarsa, tidak valid, atau peserta masih memiliki keanggotaan. Tolak pengajuan dan buat quote baru.');
        }
        // A stale version remains immutable; validate current supply before honoring it.
        $terms = $this->terms($plan,$request->quote_terms);
        $now = now();
        $grant = AccessGrant::query()->create(['user_id'=>$user->id,'grant_type'=>'member_plan','resource_type'=>'member_plan',
            'resource_id'=>$plan->id,'entitlement_version_id'=>$version->id,'starts_at'=>$now,
            'ends_at'=>$now->copy()->addDays($terms['duration_days']),'status'=>'active','granted_by'=>$actor->id]);
        AuditLog::query()->create(['actor_id'=>$actor->id,'action'=>'package.f3_qa_activation','subject_type'=>AccessGrant::class,
            'subject_id'=>$grant->id,'before_summary'=>[],'after_summary'=>['request_id'=>$request->id,'version_id'=>$version->id], 'created_at'=>$now]);
        return $grant;
    }
}
