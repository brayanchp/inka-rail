<?php

declare(strict_types=1);

namespace App\Modules\Access\Domain\Enums;

/**
 * Catalog of every permission in the system, named "{subject}.{action}".
 * This enum is the single source of truth; the seeder syncs it into the database.
 */
enum PermissionName: string
{
    case CompetitionsView = 'competitions.view';
    case CompetitionsImport = 'competitions.import';
    case TeamsView = 'teams.view';
    case PlayersView = 'players.view';

    case UsersView = 'users.view';
    case UsersCreate = 'users.create';
    case UsersUpdate = 'users.update';
    case UsersChangeStatus = 'users.change-status';

    case RolesView = 'roles.view';
    case RolesCreate = 'roles.create';
    case RolesUpdate = 'roles.update';
    case RolesDelete = 'roles.delete';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Read only permissions, granted to the "viewer" role.
     *
     * @return list<self>
     */
    public static function readOnly(): array
    {
        return [self::CompetitionsView, self::TeamsView, self::PlayersView];
    }

    public function subject(): string
    {
        return explode('.', $this->value, 2)[0];
    }

    public function action(): string
    {
        return explode('.', $this->value, 2)[1];
    }

    /**
     * Rule in the shape CASL expects: ability.can(action, subject).
     *
     * @return array{action: string, subject: string}
     */
    public function toAbilityRule(): array
    {
        return ['action' => $this->action(), 'subject' => $this->subject()];
    }

    public function label(): string
    {
        return match ($this) {
            self::CompetitionsView => 'Ver competiciones',
            self::CompetitionsImport => 'Importar competiciones',
            self::TeamsView => 'Ver equipos',
            self::PlayersView => 'Ver jugadores',
            self::UsersView => 'Ver usuarios',
            self::UsersCreate => 'Crear usuarios',
            self::UsersUpdate => 'Editar usuarios',
            self::UsersChangeStatus => 'Activar y desactivar usuarios',
            self::RolesView => 'Ver roles y permisos',
            self::RolesCreate => 'Crear roles',
            self::RolesUpdate => 'Editar roles',
            self::RolesDelete => 'Eliminar roles',
        };
    }
}
