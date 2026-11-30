<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegistroRequest;
use App\Models\Cliente;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function mostrar(): View
    {
        return view('auth.acceso');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $credenciales = [
            'email' => $request->email,
            'password' => $request->password,
            'activo' => true,
        ];

        if (! Auth::attempt($credenciales, $request->boolean('recordarme'))) {
            return back()
                ->withErrors(['email' => 'Correo o contraseña incorrectos, o la cuenta está desactivada.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended($this->rutaInicio(Auth::user()));
    }

    public function registro(RegistroRequest $request): RedirectResponse
    {
        $usuario = DB::transaction(function () use ($request) {
            $usuario = User::create([
                'nombre' => $request->nombre,
                'apellido' => $request->apellido,
                'email' => $request->email,
                'telefono' => $request->telefono,
                'password' => $request->password,
                'activo' => true,
            ]);

            Cliente::create(['user_id' => $usuario->id]);

            return $usuario;
        });

        Auth::login($usuario);
        $request->session()->regenerate();

        return redirect($this->rutaInicio($usuario))->with('exito', 'Tu cuenta fue creada. Te damos la bienvenida a Floristería Zafiro.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function correoDisponible(Request $request): JsonResponse
    {
        $email = trim((string) $request->query('email'));
        $valido = filter_var($email, FILTER_VALIDATE_EMAIL) !== false;

        $disponible = $valido && ! User::withTrashed()->where('email', $email)->exists();

        return response()->json([
            'valido' => $valido,
            'disponible' => $disponible,
        ]);
    }

    private function rutaInicio(User $usuario): string
    {
            $ruta = match ($usuario->rolSlug()) {
            'admin' => 'panel.dashboard',
            'florista' => 'taller.tablero',
            'repartidor' => 'repartidor.panel',
            default => 'inicio',
        };

        return Route::has($ruta) ? route($ruta) : url('/');
    }
}