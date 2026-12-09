<?php

namespace App\Filament\Forms\Components;

use AbanoubNassem\FilamentGRecaptchaField\Forms\Components\GRecaptcha as BaseGRecaptcha;

class GRecaptcha extends BaseGRecaptcha
{
    public function setUp(): void
    {
        parent::setUp();
        $this->dehydrated(true);
    }
}
