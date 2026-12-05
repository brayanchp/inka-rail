<?php

declare(strict_types=1);

namespace App\Modules\Access\Presentation\Http\Controllers;

use App\Modules\Access\Application\UseCases\Roles\CreateRoleUseCase;
use App\Modules\Access\Application\UseCases\Roles\DeleteRoleUseCase;
use App\Modules\Access\Application\UseCases\Roles\GetRoleUseCase;
use App\Modules\Access\Application\UseCases\Roles\ListRolesUseCase;
use App\Modules\Access\Application\UseCases\Roles\UpdateRoleUseCase;
use App\Modules\Access\Presentation\Http\Requests\SaveRoleRequest;
use App\Modules\Access\Presentation\Http\Resources\RoleResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

final class RoleController
{
    public function index(ListRolesUseCase $listRoles): AnonymousResourceCollection
    {
        return RoleResource::collection($listRoles->execute());
    }

    public function store(SaveRoleRequest $request, CreateRoleUseCase $createRole): JsonResponse
    {
        return (new RoleResource($createRole->execute($request->toRoleData())))
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $role, GetRoleUseCase $getRole): RoleResource
    {
        return new RoleResource($getRole->execute($role));
    }

    public function update(int $role, SaveRoleRequest $request, UpdateRoleUseCase $updateRole): RoleResource
    {
        return new RoleResource($updateRole->execute($role, $request->toRoleData()));
    }

    public function destroy(int $role, DeleteRoleUseCase $deleteRole): Response
    {
        $deleteRole->execute($role);

        return response()->noContent();
    }
}
