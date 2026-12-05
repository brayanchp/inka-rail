<?php

declare(strict_types=1);

namespace App\Modules\Access\Presentation\Http\Controllers;

use App\Modules\Access\Application\UseCases\Users\ActivateUserUseCase;
use App\Modules\Access\Application\UseCases\Users\CreateUserUseCase;
use App\Modules\Access\Application\UseCases\Users\DeactivateUserUseCase;
use App\Modules\Access\Application\UseCases\Users\GetUserUseCase;
use App\Modules\Access\Application\UseCases\Users\ListUsersUseCase;
use App\Modules\Access\Application\UseCases\Users\UpdateUserUseCase;
use App\Modules\Access\Presentation\Http\Requests\ListUsersRequest;
use App\Modules\Access\Presentation\Http\Requests\SaveUserRequest;
use App\Modules\Access\Presentation\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class UserController
{
    public function index(ListUsersRequest $request, ListUsersUseCase $listUsers): AnonymousResourceCollection
    {
        return UserResource::collection($listUsers->execute($request->toFilters()));
    }

    public function store(SaveUserRequest $request, CreateUserUseCase $createUser): JsonResponse
    {
        return (new UserResource($createUser->execute($request->toUserData())))
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $user, GetUserUseCase $getUser): UserResource
    {
        return new UserResource($getUser->execute($user));
    }

    public function update(int $user, SaveUserRequest $request, UpdateUserUseCase $updateUser): UserResource
    {
        return new UserResource($updateUser->execute($user, $request->toUserData()));
    }

    public function deactivate(int $user, Request $request, DeactivateUserUseCase $deactivateUser): UserResource
    {
        return new UserResource($deactivateUser->execute($user, $request->user()));
    }

    public function activate(int $user, ActivateUserUseCase $activateUser): UserResource
    {
        return new UserResource($activateUser->execute($user));
    }
}
