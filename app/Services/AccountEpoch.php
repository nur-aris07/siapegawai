<?php
namespace App\Services;
use App\Models\User;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

final class AccountEpoch
{
    // Call within the same transaction holding the account row lock.
    public static function revoke(User $user): void
    {
        $user->admin_security_version = (int)$user->admin_security_version + 1;
        $user->remember_token = Str::random(60);
        Password::broker()->deleteToken($user);
    }
    public static function requireSuperadmin(User $actor, string $password): User
    {
        $fresh = User::query()->whereKey($actor->id)->lockForUpdate()->firstOrFail();
        abort_unless($fresh->role === 'superadmin' && $fresh->status === 'active'
            && (int)$fresh->admin_security_version === (int)$actor->admin_security_version, 403);
        if (!Hash::check($password, $fresh->password)) throw ValidationException::withMessages(['current_password'=>'Kata sandi saat ini tidak sesuai.']);
        return $fresh;
    }
    public static function mark($request, User $user): void
    {
        $request->session()->put('siapegawai_admin_security_version', (int)$user->admin_security_version);
    }
}
