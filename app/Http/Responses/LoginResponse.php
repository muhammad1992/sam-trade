<?php

namespace App\Http\Responses;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Livewire\Features\SupportRedirects\Redirector;

class LoginResponse  extends \Filament\Auth\Http\Responses\LoginResponse
{
    public function toResponse($request): RedirectResponse|Redirector
    {
        // You can use the Filament facade to get the current panel and check the ID
//        if (auth()->user()->role_id == User::ADMIN_ROLE) {
//            return redirect()->to('/admin');
//        } else if (auth()->user()->role_id == User::DEPARTMENT_ROLE) {
//            return redirect()->to('/department');
//        }  else if (auth()->user()->role_id == User::COMPARATOR_ROLE) {
//            return redirect()->to('/comparator');
//        }

        return parent::toResponse($request);
    }
}
