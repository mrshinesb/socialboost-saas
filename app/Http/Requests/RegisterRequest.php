<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:10', 'confirmed'],
            'category' => [$this->is('api/*') ? 'sometimes' : 'required', 'in:personal,cafe'],
            'workspace_name' => ['sometimes', 'string', 'max:120'],
        ];
    }
}
