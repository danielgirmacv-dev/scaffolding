<?php

namespace App\Filament\Pages\Auth;

use Filament\Pages\Auth\Login as BaseLogin;
use Illuminate\Contracts\Support\Htmlable;

class Login extends BaseLogin
{
    protected static string $view = 'filament.pages.auth.login';

    public function getHeading(): string|Htmlable
    {
        return 'Sign in to EEIG Admin';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Scaffolding & Formwork Inventory Management System';
    }
}
