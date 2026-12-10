<?php
namespace App\Http\Controllers\Auth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
class AuthenticatedSessionController {
 public function create(): Response { return Inertia::render('Auth/Login'); }
 public function store(Request $request): RedirectResponse { $credentials=$request->validate(['email'=>['required','email'],'password'=>['required','string']]); if (!Auth::attempt($credentials, $request->boolean('remember'))) throw ValidationException::withMessages(['email'=>'Email atau password salah.']); $request->session()->regenerate(); return redirect()->intended('/admin/dashboard'); }
 public function destroy(Request $request): RedirectResponse { Auth::logout(); $request->session()->invalidate(); $request->session()->regenerateToken(); return redirect('/'); }
}
