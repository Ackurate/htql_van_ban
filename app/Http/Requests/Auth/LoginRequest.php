<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * The resolved rate limiting throttle key.
     */
    protected ?string $throttleKey = null;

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
            'email' => ['required', 'string', 'email'],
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

        $maxAttempts = (int) config('document.auth.max_login_attempts', 5);
        $decaySeconds = (int) config('document.auth.lockout_seconds', 900);
        $key = $this->throttleKey();

        $email = (string) $this->input('email');
        $password = (string) $this->input('password');
        $user = User::query()->where('email', $email)->first();

        if ($user && ! $user->isActive() && Hash::check($password, $user->password)) {
            app(AuditLogService::class)->record(
                action: 'LOGIN_BLOCKED_INACTIVE',
                target: $user,
                new: ['email' => $user->email, 'locked_reason' => $user->locked_reason],
                actor: $user,
            );

            RateLimiter::hit($key, $decaySeconds);

            throw ValidationException::withMessages([
                'email' => 'Tài khoản đã bị khóa. Vui lòng liên hệ Quản trị viên.',
            ]);
        }

        if (! Auth::attempt($this->only('email', 'password'), $this->boolean('remember'))) {
            RateLimiter::hit($key, $decaySeconds);

            if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
                event(new Lockout($this));
            }

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        RateLimiter::clear($key);
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        $maxAttempts = (int) config('document.auth.max_login_attempts', 5);

        if (! RateLimiter::tooManyAttempts($this->throttleKey(), $maxAttempts)) {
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
        if ($this->throttleKey !== null) {
            return $this->throttleKey;
        }

        return $this->throttleKey = static::throttleKeyFor((string) $this->string('email'));
    }

    public static function throttleKeyFor(string $email): string
    {
        return 'login|'.Str::transliterate(Str::lower($email));
    }
}
