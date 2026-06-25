<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

/**
 * @group Auth
 *
 * Управление авторизацией пользователей
 *
 * Включает регистрацию, вход, получение профиля и выход.
 */

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService $authService
    ) {}

    /**
     * Регистрация нового пользователя
     *
     * Создаёт нового пользователя и сразу авторизует его.
     *
     * @bodyParam first_name string required Имя (макс. 80 символов)
     * @bodyParam last_name string required Фамилия (макс. 80 символов)
     * @bodyParam email string required Уникальный email
     * @bodyParam password string required Минимум 6 символов + подтверждение
     * @bodyParam phone string nullable Номер телефона
     * @bodyParam address string nullable Адрес
     *
     * @response 201 {
     *   "message": "Регистрация успешна",
     *   "user": {
     *     "id": 1,
     *     "first_name": "Камилла",
     *     "last_name": "Адыева",
     *     "email": "kamilla@gmail.com",
     *     "phone": null,
     *     "role": "customer",
     *     "avatar": null,
     *     "provider": null
     *   }
     * }
     *
     * @response 422 {"message": "Ошибка авторизации", "errors": {...}}
     * @response 500 {"message": "Ошибка при регистрации"}
     */
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'first_name' => 'required|string|max:80',
            'last_name'  => 'required|string|max:80',
            'email'      => 'required|email|max:150|unique:users,email',
            'password'   => 'required|string|min:6|confirmed',
            'phone'      => 'nullable|string|max:20',
            'address'    => 'nullable|string',
        ]);

        try {
            $user = $this->authService->register($validated);
            Auth::login($user);

            return response()->json([
                'message' => 'Регистрация успешна',
                'user'    => [
                    'id'         => $user->id,
                    'first_name' => $user->first_name,
                    'last_name'  => $user->last_name,
                    'email'      => $user->email,
                    'phone'      => $user->phone,
                    'role'       => $user->role,
                    'avatar'     => $user->avatar,
                    'provider'   => $user->provider,
                ],
            ], 201);

        } catch (\Exception $e) {
            Log::error('Registration error', [
                'message' => $e->getMessage(),
                'email'   => $request->email,
            ]);

            return response()->json([
                'message' => 'Ошибка при регистрации',
            ], 500);
        }
    }

    /**
     * Вход в систему (авторизация)
     *
     * Авторизация по email и паролю.
     *
     * @bodyParam email string required
     * @bodyParam password string required
     * @bodyParam remember boolean nullable Запомнить меня
     *
     * @response 200 {
     *   "message": "Вход выполнен успешно",
     *   "user": { ... }
     * }
     * @response 422 {"message": "Ошибка авторизации", "errors": {...}}
     * @response 500 {"message": "Ошибка при входе"}
     */

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
            'remember' => 'boolean',
        ]);

        try {
            $user = $this->authService->login(
                $validated['email'],
                $validated['password'],
                $validated['remember'] ?? false
            );

            return response()->json([
                'message' => 'Вход выполнен успешно',
                'user'    => [
                    'id'         => $user->id,
                    'first_name' => $user->first_name,
                    'last_name'  => $user->last_name,
                    'email'      => $user->email,
                    'phone'      => $user->phone,
                    'role'       => $user->role,
                    'avatar'     => $user->avatar,
                    'provider'   => $user->provider,
                ],
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Ошибка авторизации',
                'errors'  => $e->errors(),
            ], 422);

        } catch (\Exception $e) {
            Log::error('Login error', [
                'message' => $e->getMessage(),
                'email'   => $request->email,
            ]);

            return response()->json([
                'message' => 'Ошибка при входе',
            ], 500);
        }
    }

    /**
     * Получить данные текущего пользователя
     *
     * Возвращает информацию о пользователе по токену.
     *
     * @authenticated
     *
     * @response 200 {
     *   "id": 1,
     *   "first_name": "Камилла",
     *   "last_name": "Адыева",
     *   "email": "kamilla@example.com",
     *   "phone": "+79991234567",
     *   "role": "customer",
     *   "avatar": null,
     *   "provider": null
     * }
     * @response 401 {"message": "Не авторизован"}
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'message' => 'Не авторизован',
            ], 401);
        }

        return response()->json([
            'id'         => $user->id,
            'first_name' => $user->first_name,
            'last_name'  => $user->last_name,
            'email'      => $user->email,
            'phone'      => $user->phone,
            'role'       => $user->role,
            'avatar'     => $user->avatar,
            'provider'   => $user->provider,
        ]);
    }

    /**
     * Выход из системы
     *
     * Удаляет текущий Sanctum-токен и инвалидирует сессию.
     *
     * @authenticated
     *
     * @response 200 {"message": "Вы вышли из системы"}
     * @response 500 {"message": "Ошибка при выходе"}
     */
    public function logout(Request $request): JsonResponse
    {
        try {
            if ($request->user() && $request->user()->currentAccessToken()) {
                $request->user()->currentAccessToken()->delete();
            }

            Auth::guard('web')->logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return response()->json([
                'message' => 'Вы вышли из системы',
            ]);

        } catch (\Exception $e) {
            Log::error('Logout error', [
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Ошибка при выходе',
            ], 500);
        }
    }
}
