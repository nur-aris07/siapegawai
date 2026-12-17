<?php

namespace App\Http\Controllers;

use Illuminate\Auth\Events\PasswordReset;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRules;

class PasswordController extends Controller
{
    public function requestForm(): View { return view('auth.forgot-password'); }
    public function sendLink(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email']]);
        $pilot=app(\App\Services\PilotAccessService::class);
        if ($pilot->enabled()) {
            $u=User::query()->where('email',mb_strtolower(trim($request->input('email'))))->first();
            if (!$u || !$pilot->canReset($u) || config('pilot.mail_enabled')!==true || !app()->environment('testing')) return back()->with('success','Jika email terdaftar, instruksi pemulihan akan dikirim.');
        }
        $email=mb_strtolower(trim($request->input('email')));
        [$account,$token]=DB::transaction(function() use($email) {
            $account=User::query()->where('email',$email)->lockForUpdate()->first();
            if (!$account || !$this->resetAllowed($account) || Password::broker()->getRepository()->recentlyCreatedToken($account)) return [null,null];
            return [$account,Password::broker()->createToken($account)];
        },3);
        if ($token!==null) { try { $account->sendPasswordResetNotification($token); } catch (\Throwable) { /* generic response; no token logging */ } }
        return back()->with('success', 'Jika email terdaftar, instruksi pemulihan akan dikirim.');
    }
    public function resetForm(Request $request, string $token): View
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->query('email', '')]);
    }
    public function reset(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required','string','max:255'], 'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRules::min(12)->letters()->numbers()],
        ]);
        $email=mb_strtolower(trim($request->input('email')));
        $status=DB::transaction(function() use($request,$email) {
            $account=User::query()->where('email',$email)->lockForUpdate()->first();
            if (!$account || !$this->resetAllowed($account) || !Password::broker()->tokenExists($account,$request->input('token'))) return Password::INVALID_TOKEN;
            $isAdmin=$account->isAdmin(); $before=(int)$account->admin_security_version;
            $account->password=Hash::make($request->input('password'));
            \App\Services\AccountEpoch::revoke($account); $account->save();
                    // Password ownership is proved by Laravel's single-use broker token.
                    // Do NOT equate a pending legacy web-registration with an admin invitation.
                    $invitation = app(\App\Services\ParticipantInvitationOnboardingService::class);
                    if ($account->role === 'participant' && $account->status === 'pending'
                        && $invitation->isAdminInvitation($account)
                        && ! $invitation->hasOwnerPassword($account)) {
                        AuditLog::query()->create([
                            'actor_id' => $account->id,
                            'action' => 'participant.invitation_password_set',
                            'subject_type' => 'user', 'subject_id' => $account->id,
                            'before_summary' => null,
                            'after_summary' => ['proof' => 'password_broker_reset'],
                            'created_at' => now(),
                        ]);
                    }
                    if ($isAdmin) {
                        AuditLog::query()->create([
                            'actor_id' => null,
                            'action' => 'admin.password_reset',
                            'subject_type' => 'user',
                            'subject_id' => $account->id,
                            'before_summary' => ['security_version' => $before],
                            'after_summary' => ['security_version' => $before + 1, 'other_sessions_revoked' => true],
                            'created_at' => now(),
                        ]);
                    }
            event(new PasswordReset($account));
            return Password::PASSWORD_RESET;
        },3);
        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('success', 'Password diperbarui. Silakan login.')
            : back()->withErrors(['email' => 'Link tidak valid atau kedaluwarsa.']);
    }
    private function resetAllowed(User $account): bool
    {
        $pilot=app(\App\Services\PilotAccessService::class);
        if ($pilot->enabled() && !$pilot->canReset($account)) return false;
        return $account->status==='active' || ($account->status==='pending' && $account->role==='participant');
    }
}
