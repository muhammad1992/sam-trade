<?php

namespace Modules\Mobile\Http\Controllers;

use App\Enums\RolesEnum;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Modules\Mobile\Http\Concerns\ApiResponses;
use Modules\Mobile\Http\Middleware\EnsureMobileAccess;
use Modules\Mobile\Http\Requests\LoginRequest;

class AuthController extends Controller
{
    use ApiResponses;

    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();

        $user = User::query()->where('username', $credentials['username'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return $this->error('Неверный логин или пароль', 'INVALID_CREDENTIALS', 401);
        }

        if (! $user->hasAnyRole(EnsureMobileAccess::ALLOWED_ROLES)) {
            return $this->error('Доступ запрещён для вашей роли', 'ROLE_FORBIDDEN', 403);
        }

        $token = $user->createToken('mobile')->plainTextToken;

        return $this->success([
            'token' => $token,
            'user' => $this->userPayload($user),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return $this->success($this->userPayload($request->user()));
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return $this->success(['message' => 'Вы вышли из системы']);
    }

    /**
     * @return array{id: int, name: string, username: string, roles: list<array{name: string, label: string}>}
     */
    private function userPayload(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'roles' => $user->getRoleNames()
                ->map(static fn (string $role): array => [
                    'name' => $role,
                    'label' => RolesEnum::tryFrom($role)?->label() ?? $role,
                ])
                ->values()
                ->all(),
        ];
    }
}
