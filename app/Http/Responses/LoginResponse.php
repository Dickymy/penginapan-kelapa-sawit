<?php

namespace App\Http\Responses;

use App\Support\SafeRedirect;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;

class LoginResponse implements LoginResponseContract
{
    public function toResponse($request)
    {
        $user = auth()->user();
        $name = Str::before(trim((string) $user->name), ' ');

        return redirect()->intended(SafeRedirect::defaultMemberHome())
            ->with('toast_success', 'Selamat datang kembali, ' . $name . '.');
    }
}
