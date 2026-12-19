<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Services\RegistrationCaptcha;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RegisterRequest extends FormRequest
{
    private ?array $identity = null;

    protected function prepareForValidation(): void
    {
        if ($this->routeIs('register.store') && $this->hasSession()) {
            $identity = $this->session()->get('signup_identity');
            if ($identity && $identity['expires'] > now()->timestamp) {
                $this->identity = $identity;
                $this->merge(['email' => $identity['email']]);
            }
        }
        if (is_string($this->input('username'))) {
            $this->merge(['username' => strtolower(trim($this->input('username')))]);
        }
        if (is_string($this->input('email'))) {
            $this->merge(['email' => strtolower(trim($this->input('email')))]);
        }
    }

    public function identity(): ?array
    {
        return $this->identity;
    }

    public function rules(): array
    {
        return [
            'username' => ['nullable', 'string', 'regex:/^[a-z0-9_]{3,32}$/', Rule::notIn(User::RESERVED_USERNAMES), 'unique:users,username'],
            'captcha_id' => ['required', 'uuid'],
            'captcha' => ['bail', 'required', 'string', 'digits:6', function ($attribute, $value, $fail) {
                if (! is_string($this->input('captcha_id')) || ! Str::isUuid($this->input('captcha_id'))
                    || ! app(RegistrationCaptcha::class)->check($this->input('captcha_id'), $value)) {
                    $fail('The code was incorrect or expired. Enter the new code.');
                }
            }],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => $this->identity ? ['exclude'] : ['required', 'string', 'min:10', 'confirmed'],
            'category' => [$this->is('api/*') ? 'sometimes' : 'required', 'in:personal,cafe'],
            'workspace_name' => ['sometimes', 'string', 'max:120'],
            'plan_id' => ['required', 'integer', Rule::exists('subscription_plans', 'id')->where('is_active', true)],
            'promo_code' => ['nullable', 'string', 'max:40'],
            'quoted_minor' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
