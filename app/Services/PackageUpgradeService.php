<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\MemberPlan;
use App\Models\PackageUpgradeRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use App\Mail\PackagePaymentConfirmationMail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Manual external settlement. Creating or viewing a request never changes membership. */
class PackageUpgradeService
{
    public function __construct(private readonly MemberPlanService $plans, private readonly WhatsAppLinkService $whatsApp) {}

    public function request(User $participant, MemberPlan $target): PackageUpgradeRequest
    {
        return DB::transaction(function () use ($participant, $target): PackageUpgradeRequest {
            $participant = User::query()->lockForUpdate()->findOrFail($participant->id);
            abort_unless($participant->role === 'participant' && $participant->status === 'active', 403);
            $target = MemberPlan::query()->lockForUpdate()->findOrFail($target->id);
            $focus = $target->code === MemberEntitlementService::FOCUS;
            if (!$focus && app(MemberEntitlementService::class)->enabled()) abort(403, 'Skenario F3 hanya menggunakan quote Paket Fokus.');
            $quote = $focus ? app(MemberEntitlementService::class)->quote($target) : null;
            if (!$focus && ($target->is_archived || $target->availability !== 'requestable' || !$target->published_version_id)) {
                throw ValidationException::withMessages(['package' => 'Paket belum menerima pengajuan.']);
            }
            $membership = $this->plans->current($participant);
            $current = $membership['plan'];
            if ($focus && ($membership['active_membership'] || $current->code !== MemberEntitlementService::BASIC)) {
                throw ValidationException::withMessages(['package'=>'Quote QA hanya untuk peserta Akses Dasar tanpa grant legacy/aktif.']);
            }
            if ($current->id === $target->id) {
                throw ValidationException::withMessages(['package' => 'Paket ini sudah digunakan.']);
            }
            // Exactly one open request per user; duplicate submission returns the same reference.
            $pending = PackageUpgradeRequest::query()->where('user_id', $participant->id)
                ->where('status', 'pending')->lockForUpdate()->first();
            if ($pending) {
                if ($pending->target_member_plan_id === $target->id) return $pending;
                throw ValidationException::withMessages(['package' => 'Selesaikan pengajuan sebelumnya sebelum memilih paket lain.']);
            }
            $request = PackageUpgradeRequest::query()->create([
                'reference' => 'SGP-'.strtoupper(Str::random(16)),
                'user_id' => $participant->id, 'from_member_plan_id' => $current->id,
                'target_member_plan_id' => $target->id,
                'target_published_version_id' => $target->published_version_id,
                'status' => 'pending',
            ] + ($focus ? ['quote_terms'=>$quote,'quote_expires_at'=>now()->addHours(24)] : []));
            AuditLog::query()->create(['actor_id' => $participant->id, 'action' => 'package.request_created',
                'subject_type' => PackageUpgradeRequest::class, 'subject_id' => $request->id,
                'before_summary' => [], 'after_summary' => ['reference' => $request->reference, 'target' => $target->code],
                'created_at' => now()]);
            return $request;
        }, 3);
    }

    public function whatsappUrl(PackageUpgradeRequest $request): ?string
    {
        if ($request->quote_terms || $request->targetPlan?->code === MemberEntitlementService::FOCUS) return null;
        $number = $this->whatsApp->officialNumber();
        if (!$number) return null;
        $message = $this->whatsappMessage($request);
        return 'https://wa.me/'.$number.'?'.http_build_query(['text' => $message], '', '&', PHP_QUERY_RFC3986);
    }

    public function whatsappMessage(PackageUpgradeRequest $request): string
    {
        return 'Halo admin SIAPEGAWAI, saya ingin mendapatkan petunjuk pembayaran dan mengonfirmasi pengajuan paket dengan referensi '.$request->reference.'.';
    }

    public function decide(User $actor, PackageUpgradeRequest $request, string $decision, string $reason, bool $manualVerified = false, ?string $paymentMethod = null): void
    {
        abort_unless($actor->role === 'superadmin' && $actor->status === 'active', 403);
        if ($decision === 'completed' && !$manualVerified) {
            throw ValidationException::withMessages(['manual_verified' => 'Konfirmasi verifikasi manual wajib diberikan.']);
        }
        DB::transaction(function () use ($actor, $request, $decision, $reason, $paymentMethod): void {
            $participant = User::query()->lockForUpdate()->findOrFail($request->user_id);
            $request = PackageUpgradeRequest::query()->lockForUpdate()->findOrFail($request->id);
            if ($request->status !== 'pending') {
                throw ValidationException::withMessages(['request' => 'Pengajuan sudah diproses.']);
            }
            $receipt=[];
            $current = $this->plans->current($participant)['plan'];
            if ($decision === 'completed') {
                if ($current->id !== $request->from_member_plan_id) {
                    throw ValidationException::withMessages(['request' => 'Paket peserta berubah setelah pengajuan; tinjau kembali sebelum memproses.']);
                }
                // Existing service enforces superadmin/active participant, and keeps QQ usage + CAT history.
                $target = MemberPlan::query()->findOrFail($request->target_member_plan_id);
                if ($target->code === MemberEntitlementService::FOCUS) {
                    // Verify the existing entitlement gate before accepting any payment metadata.
                    abort_unless(app(MemberEntitlementService::class)->enabled(),403);
                    $method=trim((string)$paymentMethod);
                    if ($method==='' || mb_strlen($method)>80) throw ValidationException::withMessages(['payment_method'=>'Isi metode pembayaran yang disimulasikan.']);
                    $grant = app(MemberEntitlementService::class)->activate($actor,$participant,$request);
                    $terms=$request->quote_terms;
                    $receipt=['payment_confirmation'=>[
                        'reference'=>$request->reference, 'participant'=>$participant->name, 'recipient'=>$participant->email,
                        'package'=>$request->targetVersion->title, 'version'=>(int)$request->targetVersion->version_no,
                        'amount_idr'=>(int)$terms['price_idr'], 'duration_days'=>(int)$terms['duration_days'],
                        'method'=>$method, 'confirmed_at'=>$grant->starts_at->toIso8601String(),
                        'access_starts_at'=>$grant->starts_at->toIso8601String(),
                        'access_ends_at'=>$grant->ends_at->toIso8601String(), 'qa'=>true,
                    ],'receipt_email_status'=>'pending'];
                } else {
                    $this->plans->setPlan($actor, $participant, $target, $reason);
                }
            }
            $request->update(['status' => $decision, 'admin_reason' => $reason,
                'processed_by' => $actor->id, 'processed_at' => isset($grant) ? $grant->starts_at : now()]+$receipt);
            if ($receipt) {
                // Commit the confirmation with activation. Email simulation can never roll it back.
                $receiptId=(int)$request->id;
                DB::afterCommit(function () use ($receiptId): void { $this->simulateReceiptEmail($receiptId); });
            }
            AuditLog::query()->create(['actor_id' => $actor->id, 'action' => 'package.request_'.$decision,
                'subject_type' => PackageUpgradeRequest::class, 'subject_id' => $request->id,
                'before_summary' => ['status' => 'pending'],
                'after_summary' => ['status' => $decision, 'reference' => $request->reference, 'reason' => $reason, 'confirmation_created'=>(bool)$receipt],
                'created_at' => now()]);
        }, 3);
    }
    /** Only QA array transport is allowed; never send external SMTP from this feature wave. */
    private function simulateReceiptEmail(int $id): void
    {
        try {
            if (!app(MemberEntitlementService::class)->enabled() || config('mail.mailers.array.transport')!=='array') return;
            $request=PackageUpgradeRequest::query()->findOrFail($id);
            $receipt=$request->payment_confirmation;
            if ($request->status!=='completed' || !is_array($receipt) || ($receipt['qa']??false)!==true || $request->receipt_email_status!=='pending') return;
            Mail::mailer('array')->to($receipt['recipient'])->send(new PackagePaymentConfirmationMail($receipt));
            $request->update(['receipt_email_status'=>'simulated']);
        } catch (\Throwable) {
            // No credentials or recipient data in logs; committed activation remains authoritative.
            try { PackageUpgradeRequest::query()->whereKey($id)->where('receipt_email_status','pending')->update(['receipt_email_status'=>'failed']); } catch (\Throwable) {}
        }
    }
}
