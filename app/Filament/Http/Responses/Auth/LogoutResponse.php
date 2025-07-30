<?php

namespace App\Filament\Http\Responses\Auth;

use Illuminate\Http\RedirectResponse;

class LogoutResponse extends \Filament\Auth\Http\Responses\LogoutResponse
{
    public function toResponse($request): RedirectResponse
    {
        return redirect()->to(
            '/',
        );
    }
}
