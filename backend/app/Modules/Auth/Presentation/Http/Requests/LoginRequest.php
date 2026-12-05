<?php

declare(strict_types=1);

namespace App\Modules\Auth\Presentation\Http\Requests;

use App\Modules\Auth\Domain\DTOs\LoginCredentials;
use Illuminate\Foundation\Http\FormRequest;

final class LoginRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ];
    }

    public function toCredentials(): LoginCredentials
    {
        return new LoginCredentials(
            email: $this->string('email')->trim()->lower()->toString(),
            password: $this->string('password')->toString(),
        );
    }
}
