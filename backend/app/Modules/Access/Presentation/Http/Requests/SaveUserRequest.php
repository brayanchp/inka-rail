<?php

declare(strict_types=1);

namespace App\Modules\Access\Presentation\Http\Requests;

use App\Modules\Access\Domain\DTOs\UserData;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Used to create (POST) and update (PUT) users. On update the password is optional.
 */
final class SaveUserRequest extends FormRequest
{
    /**
     * @return array<string, list<string|ValidationRule|object>>
     */
    public function rules(): array
    {
        $isCreate = $this->isMethod('POST');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required', 'string', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($this->route('user')),
            ],
            'password' => [$isCreate ? 'required' : 'nullable', 'string', Password::min(8), 'max:255'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => [
                'string', 'distinct',
                Rule::exists('roles', 'name')->where('guard_name', 'api'),
            ],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => mb_strtolower(trim($this->input('email')))]);
        }
    }

    public function toUserData(): UserData
    {
        return new UserData(
            name: $this->string('name')->trim()->toString(),
            email: $this->string('email')->toString(),
            password: $this->filled('password') ? $this->string('password')->toString() : null,
            roles: array_values($this->array('roles')),
        );
    }
}
