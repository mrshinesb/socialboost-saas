<?php

namespace Tests;

use App\Services\RegistrationCaptcha;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function captchaFields(): array
    {
        $id = app(RegistrationCaptcha::class)->issue()['captcha_id'];

        return ['captcha_id' => $id, 'captcha' => cache("signup-captcha:$id")];
    }

    protected function registerVerified(array $data): void
    {
        $this->post('/register', $data + $this->captchaFields())->assertRedirect('/email/verify');
        auth()->user()->markEmailAsVerified();
    }
}
