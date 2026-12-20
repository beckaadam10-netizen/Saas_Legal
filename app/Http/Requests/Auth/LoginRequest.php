<?php

namespace App\Http\Requests\Auth;

use App\Models\Cliente;
use App\Models\Estudio;
use App\Support\EstudioActual;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Puede ser el email del staff o el DNI de un cliente, así que no exigimos formato email.
            'email' => ['required', 'string'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $identificador = trim((string) $this->string('email'));

        // Dos estudios pueden tener clientes con el mismo DNI: solo se los puede
        // reconocer desde la página de su estudio (/estudio/{estudio}/login).
        if (! str_contains($identificador, '@') && ! EstudioActual::get()) {
            throw ValidationException::withMessages([
                'email' => 'Ingresá con tu email. Si sos cliente, entrá desde el enlace que te pasó tu estudio.',
            ]);
        }

        $autenticado = str_contains($identificador, '@')
            ? Auth::attempt($this->only('email', 'password'), $this->boolean('remember'))
            : $this->autenticarComoCliente($identificador);

        if (! $autenticado) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        if (! Auth::user()->activo) {
            Auth::logout();

            throw ValidationException::withMessages([
                'email' => 'Tu usuario está inactivo. Contactá a un administrador.',
            ]);
        }

        if (Auth::user()->esCliente() && ! Auth::user()->cliente?->activo) {
            Auth::logout();

            throw ValidationException::withMessages([
                'email' => 'Tu acceso está inactivo. Contactá a tu estudio.',
            ]);
        }

        if (! Auth::user()->es_superadmin && ! Auth::user()->estudio?->habilitado()) {
            Estudio::ofrecerPagoEnLogin(Auth::user());
            Auth::logout();

            throw ValidationException::withMessages([
                'email' => 'La cuenta de tu estudio está suspendida. Si sos quien la administra, comunicate con Metaline Legal para reactivarla.',
            ]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Los clientes entran con su DNI y la contraseña que eligieron.
     */
    private function autenticarComoCliente(string $dni): bool
    {
        $cliente = Cliente::activos()->where('dni', $dni)->first();

        return $cliente && Auth::attempt(
            ['cliente_id' => $cliente->id, 'password' => $this->input('password')],
            $this->boolean('remember')
        );
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('email')).'|'.$this->ip());
    }
}
