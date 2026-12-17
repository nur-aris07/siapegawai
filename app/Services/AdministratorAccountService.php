<?php
namespace App\Services;

use App\Models\{User,AuditLog};
use App\Notifications\AdministratorInvitation;
use Illuminate\Support\Facades\{DB,Password,Hash};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\QueryException;

final class AdministratorAccountService
{
    public function invited(User $user): bool
    {
        return $user->role === 'operational_admin' && AuditLog::query()->where('subject_type','user')
            ->where('subject_id',$user->id)->where('action','administrator.created')->exists();
    }
    private function audit(User $target, ?User $actor, string $action, ?array $before, array $after): void
    {
        AuditLog::query()->create(['actor_id'=>$actor?->id,'subject_type'=>'user','subject_id'=>$target->id,
            'action'=>'administrator.'.$action,'before_summary'=>$before,'after_summary'=>$after,'created_at'=>now()]);
    }
    public function create(User $actor, array $data): User
    {
        try {
            return DB::transaction(function() use($actor,$data) {
                $actor=AccountEpoch::requireSuperadmin($actor,$data['current_password']);
                $target=new User(); $target->name=$data['name']; $target->email=$data['email'];
                $target->password=Str::random(64); $target->role='operational_admin'; $target->status='pending'; $target->save();
                $this->audit($target,$actor,'created',null,['status'=>'pending','role'=>'operational_admin','reason'=>$data['reason']]);
                return $target;
            },3);
        } catch(QueryException $e) {
            if (User::query()->where('email',$data['email'])->exists()) throw ValidationException::withMessages(['email'=>'Email sudah digunakan.']);
            throw $e;
        }
    }
    public function issue(User $actor, User $target, array $data): string
    {
        [$account,$token,$status]=DB::transaction(function() use($actor,$target,$data) {
            $actor=AccountEpoch::requireSuperadmin($actor,$data['current_password']);
            $account=User::query()->whereKey($target->id)->lockForUpdate()->firstOrFail();
            abort_unless($this->invited($account) && $account->status==='pending',404);
            $enabled=config('accounts.staff_invitation_mail')===true && !config('pilot.mode')
                && (app()->environment('testing') || config('mail.default')==='smtp');
            $repo=Password::broker()->getRepository();
            $status=!$enabled?'disabled':($repo->recentlyCreatedToken($account)?'throttled':'issued');
            $token=$status==='issued'?Password::broker()->createToken($account):null;
            $this->audit($account,$actor,'invitation_'.$status,null,['reason'=>$data['reason'],'outcome'=>$status]);
            return [$account,$token,$status];
        },3);
        if ($token===null) return $status;
        try { $account->notify(new AdministratorInvitation($token)); $status='mailer_accepted'; }
        catch(\Throwable) { $status='failed'; }
        $this->audit($account,$actor,'invitation_'.$status,null,['outcome'=>$status]);
        return $status;
    }
    public function activate(string $email,string $token,string $password): bool
    {
        return DB::transaction(function() use($email,$token,$password) {
            $account=User::query()->where('email',$email)->lockForUpdate()->first();
            if (!$account || !$this->invited($account) || $account->status!=='pending' || !Password::broker()->tokenExists($account,$token)) return false;
            $account->password=Hash::make($password); $account->status='active'; $account->activated_at=now();
            AccountEpoch::revoke($account); $account->save();
            $this->audit($account,$account,'invitation_activated',['status'=>'pending'],['status'=>'active','security_version'=>(int)$account->admin_security_version]);
            return true;
        },3);
    }
    public function changeStatus(User $actor,User $target,array $data): void
    {
        DB::transaction(function() use($actor,$target,$data) {
            $actor=AccountEpoch::requireSuperadmin($actor,$data['current_password']);
            $account=User::query()->whereKey($target->id)->lockForUpdate()->firstOrFail();
            abort_unless($account->role==='operational_admin',404);
            $before=$account->status;
            $next=match(true) {
                $data['action']==='suspend' && $before==='active'=>'suspended',
                $data['action']==='restore' && $before==='suspended' && $account->suspended_at!==null && ($account->activated_at!==null || AuditLog::query()->where('subject_type','user')->where('subject_id',$account->id)->where('action','administrator.suspended')->exists())=>'active',
                default=>throw ValidationException::withMessages(['action'=>'Transisi status tidak diizinkan.']),
            };
            $account->status=$next; $account->suspended_at=$next==='suspended'?now():null;
            AccountEpoch::revoke($account); $account->save();
            $this->audit($account,$actor,$next==='active'?'restored':'suspended',['status'=>$before],['status'=>$next,'reason'=>$data['reason'],'security_version'=>(int)$account->admin_security_version]);
        },3);
    }
}
