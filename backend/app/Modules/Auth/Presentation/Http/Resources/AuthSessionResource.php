<?php

declare(strict_types=1);

namespace App\Modules\Auth\Presentation\Http\Resources;

use App\Modules\Auth\Domain\DTOs\AuthSession;
use App\Modules\Auth\Domain\DTOs\IssuedToken;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property-read AuthSession $resource
 */
final class AuthSessionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'access_token' => $this->resource->token->accessToken,
            'token_type' => IssuedToken::TYPE,
            'expires_at' => $this->resource->token->expiresAt?->format(DATE_ATOM),
            'user' => new AuthenticatedUserResource($this->resource->user),
        ];
    }
}
