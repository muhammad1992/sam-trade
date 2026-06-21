<?php

namespace Modules\Mobile\Http\Middleware;

use App\Enums\RolesEnum;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureMobileAccess
{
    /**
     * Ilovaga faqat omborchi (storekeeper) va direktor (director) kira oladi.
     *
     * @var list<string>
     */
    public const ALLOWED_ROLES = [
        RolesEnum::STOREKEEPER->value,
        RolesEnum::DIRECTOR->value,
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->hasAnyRole(self::ALLOWED_ROLES)) {
            return response()->json([
                'success' => false,
                'message' => 'Доступ запрещён для вашей роли',
                'code' => 'ROLE_FORBIDDEN',
            ], 403);
        }

        return $next($request);
    }
}
