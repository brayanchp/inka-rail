<?php

declare(strict_types=1);

namespace App\Modules\Auth\Presentation\Http\Controllers;

use App\Modules\Auth\Application\UseCases\LoginUseCase;
use App\Modules\Auth\Application\UseCases\LogoutUseCase;
use App\Modules\Auth\Presentation\Http\Requests\LoginRequest;
use App\Modules\Auth\Presentation\Http\Resources\AuthenticatedUserResource;
use App\Modules\Auth\Presentation\Http\Resources\AuthSessionResource;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class AuthController
{
    public function login(LoginRequest $request, LoginUseCase $login): AuthSessionResource
    {
        return new AuthSessionResource($login->execute($request->toCredentials()));
    }

    public function logout(Request $request, LogoutUseCase $logout): Response
    {
        $logout->execute($request->user());

        return response()->noContent();
    }

    public function me(Request $request): AuthenticatedUserResource
    {
        return new AuthenticatedUserResource($request->user());
    }
}
