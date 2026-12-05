<?php

declare(strict_types=1);

namespace App\Modules\Access\Infrastructure\Repositories;

use App\Modules\Access\Domain\Contracts\UserRepositoryInterface;
use App\Modules\Access\Domain\DTOs\UserData;
use App\Modules\Access\Domain\DTOs\UserFilters;
use App\Modules\Access\Infrastructure\Models\User;
use App\Shared\Domain\Exceptions\ResourceNotFoundException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final class EloquentUserRepository implements UserRepositoryInterface
{
    public function findByEmail(string $email): ?User
    {
        return User::query()->where('email', mb_strtolower(trim($email)))->first();
    }

    public function getById(int $id): User
    {
        return User::query()->with('roles')->find($id)
            ?? throw new ResourceNotFoundException('user', $id);
    }

    public function paginate(UserFilters $filters): LengthAwarePaginator
    {
        return User::query()
            ->with('roles')
            ->when($filters->search, fn (Builder $query, string $search) => $query->where(
                fn (Builder $query) => $query
                    ->whereLike('name', "%{$search}%")
                    ->orWhereLike('email', "%{$search}%"),
            ))
            ->when($filters->role, fn (Builder $query, string $role) => $query->role($role))
            ->when($filters->isActive !== null, fn (Builder $query) => $query->where('is_active', $filters->isActive))
            ->orderBy('name')
            ->paginate($filters->perPage);
    }

    public function create(UserData $data): User
    {
        return DB::transaction(function () use ($data): User {
            $user = User::query()->create([
                'name' => $data->name,
                'email' => $data->email,
                'password' => $data->password,
                'is_active' => true,
            ]);
            $user->syncRoles($data->roles);

            return $user->load('roles');
        });
    }

    public function update(User $user, UserData $data): User
    {
        return DB::transaction(function () use ($user, $data): User {
            $user->fill(['name' => $data->name, 'email' => $data->email]);

            if ($data->password !== null) {
                $user->password = $data->password;
            }

            $user->save();
            $user->syncRoles($data->roles);

            return $user->load('roles');
        });
    }

    public function setActive(User $user, bool $active): User
    {
        $user->forceFill(['is_active' => $active])->save();

        return $user;
    }

    public function countActiveWithRole(string $role, ?int $exceptUserId = null): int
    {
        return User::query()
            ->role($role)
            ->where('is_active', true)
            ->when($exceptUserId !== null, fn (Builder $query) => $query->whereKeyNot($exceptUserId))
            ->count();
    }
}
