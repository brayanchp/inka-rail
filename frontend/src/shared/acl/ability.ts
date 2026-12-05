import { createMongoAbility, type MongoAbility } from '@casl/ability'

/** Rule as sent by the API in /me and /login: permission "users.create" => { action: 'create', subject: 'users' }. */
export interface AbilityRule {
  action: string
  subject: string
}

/** [action, subject], e.g. ['create', 'users']. */
export type Permission = [action: string, subject: string]

export type AppAbility = MongoAbility<Permission>

/**
 * Single ability instance for the SPA. It only hides or disables UI:
 * the API checks every permission again on the server.
 */
export const ability: AppAbility = createMongoAbility<Permission>([])

export function updateAbility(rules: AbilityRule[]): void {
  ability.update(rules)
}
