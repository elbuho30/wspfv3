<?php

namespace App\Filament\Pages\Auth;

use App\Filament\Forms\Components\GRecaptcha;
use Filament\Forms\Form;
use Filament\Pages\Auth\Login as BaseAuth;

class Login extends BaseAuth
{
    public function form(Form $form): Form
    {
        return $form
            ->schema([
                $this->getEmailFormComponent(),
                $this->getPasswordFormComponent(),
                $this->getCaptchaFormComponent(),
                $this->getRememberFormComponent(),
            ])
            ->statePath('data');
    }

    protected function getCaptchaFormComponent(): GRecaptcha
    {
        return GRecaptcha::make('g-recaptcha');
    }
}
