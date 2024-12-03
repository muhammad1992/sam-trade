<?php

namespace App\Filament\Http\Responses\Auth;

use Filament\Http\Responses\Auth\LogoutResponse as LogoutResponseBase;
use Illuminate\Http\RedirectResponse;

class LogoutResponse extends LogoutResponseBase
{
    public function toResponse($request): RedirectResponse
    {
        return redirect()->to(
            '/',
        );
    }
}
