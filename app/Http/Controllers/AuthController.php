<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $datos = $request->validate(['usuario' => 'required|string', 'password' => 'required|string'],
            [], ['usuario' => 'usuario', 'password' => 'contraseña']);

        if (! Auth::attempt(['usuario' => $datos['usuario'], 'password' => $datos['password'], 'activo' => true])) {
            return back()->withInput($request->only('usuario'))->withErrors(['usuario' => 'Usuario o contraseña incorrectos.']);
        }
        $request->session()->regenerate();

        return redirect()->route('inicio');
    }

    /** Cada rol entra a su pantalla principal. */
    public function inicio(Request $request): RedirectResponse
    {
        return match ($request->user()->rol) {
            'admin' => redirect()->route('dashboard'),
            'cocina' => redirect()->route('cocina.index'),
            default => redirect()->route('pedidos.create'),
        };
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
