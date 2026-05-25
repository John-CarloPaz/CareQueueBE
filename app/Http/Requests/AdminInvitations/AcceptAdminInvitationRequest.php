<?php

namespace App\Http\Requests\AdminInvitations;

use Illuminate\Foundation\Http\FormRequest;

class AcceptAdminInvitationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'token' => ['required', 'string'],
            'username' => ['required', 'string', 'alpha_dash', 'min:3', 'max:30'],
            'name' => ['nullable', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }
}
