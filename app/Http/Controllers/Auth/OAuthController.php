<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\OAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;

class OAuthController extends Controller
{
    // Список поддерживаемых провайдеров
    private const ALLOWED_PROVIDERS = ['google', 'github'];

    public function __construct(
        private readonly OAuthService $oauthService
    ) {}

    /**
     * Шаг 1: Перенаправляем пользователя к провайдеру.
     */
    /**
     * Шаг 1: Перенаправляем пользователя к провайдеру.
     */
    public function redirect(string $provider): RedirectResponse
    {
        if (!$this->isValidProvider($provider)) {
            abort(404, 'Провайдер не поддерживается');
        }

        try {
            Log::info('OAuth Redirect started', ['provider' => $provider]);

            // Для Google добавляем параметр prompt=select_account
            if ($provider === 'google') {
                return Socialite::driver('google')
                    ->with([
                        'prompt' => 'select_account', // ← Показывает выбор аккаунта
                    ])
                    ->redirect();
            }

            return Socialite::driver($provider)->redirect();

        } catch (\Exception $e) {
            Log::error('OAuth Redirect Error', [
                'provider' => $provider,
                'message'  => $e->getMessage(),
                'trace'    => $e->getTraceAsString(),
            ]);

            return redirect('http://localhost:5173/login')
                ->with('error', 'Ошибка подключения к Google. Попробуйте позже.');
        }
    }

    /**
     * Шаг 2: Обрабатываем callback от провайдера.
     */
    public function callback(string $provider): RedirectResponse
    {
        if (!$this->isValidProvider($provider)) {
            abort(404, 'Провайдер не поддерживается');
        }

        try {
            Log::info('OAuth Callback started', [
                'provider' => $provider,
                'query'    => request()->query()
            ]);

            $oauthUser = Socialite::driver($provider)->user();

            Log::info('OAuth User received', [
                'email' => $oauthUser->getEmail(),
                'id'    => $oauthUser->getId(),
                'name'  => $oauthUser->getName()
            ]);

            $user = $this->oauthService->findOrCreateUser($oauthUser, $provider);

            Log::info('User prepared for login', [
                'user_id' => $user->id,
                'email'   => $user->email,
                'is_active' => $user->is_active
            ]);

            if (!$user->is_active) {
                Log::warning('User is not active', ['user_id' => $user->id]);
                return redirect('http://localhost:5173/login')
                    ->with('error', 'Ваш аккаунт деактивирован.');
            }

            Auth::login($user, remember: true);

            Log::info('User successfully logged in', ['user_id' => $user->id]);

            // Редирект на дашборд с параметром успеха
            return redirect('http://localhost:5173/dashboard?oauth=success');

        } catch (\Exception $e) {
            Log::error('OAuth Callback Error', [
                'provider' => $provider,
                'message'  => $e->getMessage(),
                'trace'    => $e->getTraceAsString(),
            ]);

            return redirect('http://localhost:5173/login')
                ->with('error', 'Не удалось войти через ' . $provider . '. Попробуйте ещё раз.');
        }
    }

    /**
     * Проверка валидности провайдера.
     */
    private function isValidProvider(string $provider): bool
    {
        return in_array($provider, self::ALLOWED_PROVIDERS, true);
    }
}
