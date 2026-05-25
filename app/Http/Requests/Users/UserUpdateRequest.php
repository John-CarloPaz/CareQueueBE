<?php

namespace App\Http\Requests\Users;

use Illuminate\Foundation\Http\FormRequest;

class UserUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $userId = $this->route('user')?->id;

        return [
            'role' => ['sometimes', 'nullable', 'in:super_admin,admin,doctor,patient'],
            'name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'username' => ['sometimes', 'required', 'string', 'alpha_dash', 'min:3', 'max:30', 'unique:users,username,' . ($userId ?? 'NULL') . ',id'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255', 'unique:users,email,' . ($userId ?? 'NULL') . ',id'],
            'mobile' => ['sometimes', 'nullable', 'string', 'max:50', 'unique:users,mobile,' . ($userId ?? 'NULL') . ',id'],
            'avatar_url' => ['sometimes', 'nullable', 'string', 'max:2048'],
            'is_active' => ['sometimes', 'boolean'],
            'password' => ['sometimes', 'nullable', 'string', 'min:8', 'confirmed'],
        ];
    }
}
