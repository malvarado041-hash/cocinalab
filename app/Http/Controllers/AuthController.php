<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'Usuario' => 'required|string',
            'contrasena' => 'required|string',
        ], [], [
            'Usuario' => 'usuario',
            'contrasena' => 'contraseña',
        ]);

        $user = User::where('name', $credentials['Usuario'])->first();

        if (! $user || ! Hash::check($credentials['contrasena'], $user->password)) {
            return back()
                ->withErrors(['Usuario' => 'Usuario o contraseña incorrectos.'])
                ->onlyInput('Usuario');
        }

        if ($user->isPending()) {
            return back()
                ->withErrors(['Usuario' => 'Tu cuenta está pendiente de aprobación por un administrador.'])
                ->onlyInput('Usuario');
        }

        if (! $user->isActive()) {
            return back()
                ->withErrors(['Usuario' => 'Tu cuenta ha sido desactivada. Contacta al administrador.'])
                ->onlyInput('Usuario');
        }

        // Sin "remember me": la sesión vive solo en la cookie de sesión,
        // que expira al cerrar el navegador / apagar el equipo.
        Auth::login($user, false);
        $user->forceFill(['remember_token' => null])->save();
        $request->session()->regenerate();

        if ($user->isSistemas()) {
            return redirect()->route('admin.sistemas');
        }

        if ($user->isAlmacen()) {
            return redirect()->route('admin.almacen.index');
        }

        if ($user->hasRole('cocinero')) {
            return redirect()->route('admin.cocina.index');
        }

        if ($user->hasRole('mesero')) {
            return redirect()->route('admin.inicio');
        }
        if ($user->hasRole('capitan')) {
            return redirect()->route('admin.salon.index');
        }
        if ($user->hasRole('cajero')) {
            return redirect()->route('admin.caja.index');
        }

        if ($user->isAdmin() || $user->isSistemas()) {
            return redirect()->route('admin.dashboard');
        }

        return redirect()->route('home');
    }

    public function showRegister()
    {
        return view('auth.register');
    }    public function register(Request $request)
    {
        $data = $request->validate([
            'txtNombre' => 'required|string|max:200|unique:users,name',
            'txtCorreo' => 'required|email|max:200|unique:users,email',
            'contrasena' => 'required|string|min:4',
        ], [], [
            'txtNombre' => 'nombre',
            'txtCorreo' => 'correo',
            'contrasena' => 'contraseña',
        ]);

        $user = User::create([
            'name' => $data['txtNombre'],
            'email' => $data['txtCorreo'],
            'password' => Hash::make($data['contrasena']),
            'status' => 'pendiente',
        ]);

        return redirect()->route('login')->with('success', 'Registro exitoso. Tu cuenta está pendiente de aprobación por un administrador.');
    }

    public function showForgot()
    {
        return view('auth.forgot');
    }

    public function forgot(Request $request)
    {
        $data = $request->validate([
            'Usuario' => 'required|string',
        ], [], [
            'Usuario' => 'usuario',
        ]);

        $user = User::where('name', $data['Usuario'])->first();

        // Respuesta genérica para no revelar qué usuarios existen.
        if ($user) {
            $user->forceFill(['password_reset_requested_at' => now()])->save();
        }

        return redirect()->route('login')->with(
            'success',
            'Si el usuario existe, se habilitó la recuperación. Un administrador podrá cambiar tu contraseña.'
        );
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // Borra también la cookie "remember me" si existía de sesiones anteriores.
        $rememberCookie = Auth::getRecallerName();
        $response = redirect()->route('login');

        return $response->withCookie(\Illuminate\Support\Facades\Cookie::forget($rememberCookie));
    }
}
