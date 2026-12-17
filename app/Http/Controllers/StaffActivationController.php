<?php
namespace App\Http\Controllers;
use App\Services\AdministratorAccountService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
final class StaffActivationController extends Controller
{
    public function form(Request $request,string $token)
    { return response()->view('auth.staff-activation',['token'=>$token,'email'=>$request->query('email','')])->header('Cache-Control','no-store')->header('Referrer-Policy','no-referrer'); }
    public function activate(Request $request,AdministratorAccountService $service)
    {
        $data=$request->validate(['email'=>'required|email|max:255','token'=>'required|string|max:255','password'=>['required','confirmed',Password::min(12)->letters()->numbers()]]);
        if(!$service->activate(mb_strtolower(trim($data['email'])),$data['token'],$data['password'])) return back()->withErrors(['email'=>'Undangan tidak valid atau kedaluwarsa.']);
        return redirect()->route('login')->with('success','Akun aktif. Silakan masuk.');
    }
}
