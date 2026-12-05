<?php

declare(strict_types=1);

namespace App\Modules\Access\Presentation\Http\Controllers;

use App\Modules\Access\Application\UseCases\Permissions\ListPermissionsUseCase;
use App\Modules\Access\Presentation\Http\Resources\PermissionResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class PermissionController
{
    public function index(ListPermissionsUseCase $listPermissions): AnonymousResourceCollection
    {
        return PermissionResource::collection($listPermissions->execute());
    }
}
