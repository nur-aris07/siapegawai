<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
final class EnsureAccountEpoch
{
    public function handle(Request $request,Closure $next)
    {
        if($user=$request->user()) {
            $current=$user->fresh(); abort_unless($current,403);
            $expected=(int)$current->admin_security_version;
            $actual=$request->session()->get('siapegawai_admin_security_version',0);
            if (!is_int($actual)||$actual!==$expected) {
                Auth::logout(); $request->session()->invalidate(); $request->session()->regenerateToken();
                return redirect()->route('login')->with('error','Sesi berakhir setelah perubahan keamanan. Silakan masuk kembali.');
            }
            $user->setRawAttributes($current->getAttributes(),true); $user->setRelations([]);
        }
        return $next($request);
    }
}
