<?php

use Kirby\Cms\App;
use Kirby\Data\Data;

/**
 * Role-aware Blueprint loader and filter.
 *
 * This class allows loading a blueprint from an arbitrary source file
 * (e.g. plugin blueprints) and dynamically filtering its nodes based
 * on the current user's role.
 *
 * Supported keys inside blueprint nodes:
 * - role: admin
 * - role: "!admin"
 * - roles: [admin, editor]
 * - roles: ["!viewer"]
 *
 * Deny rules always win over allow rules.
 */

final class RoleBlueprints
{
    
    /**
     * Creates a blueprint loader closure for a given source file.
     *
     * The returned closure will be executed by Kirby when the blueprint
     * is requested and will load and filter the source blueprint based
     * on the current user's role.
     */
    public static function read(string $sourceFile): Closure
    {
        return fn ($kirby) => self::load($kirby, $sourceFile);
    }

    /**
     * Loads a blueprint file and applies role-based filtering.
     *
     * The blueprint file is read using Kirby\Data\Data::read(),
     * so YAML/JSON formats are supported.
     */
    public static function load(App $kirby, string $sourceFile): array
    {
        if (!is_file($sourceFile)) {
            return [];
        }

        try {
            $blueprint = Data::read($sourceFile);
            if (!is_array($blueprint)) {
                return [];
            }
        } catch (Throwable $e) {
            return [];
        }

        $role = $kirby->user()?->role()->id() ?? 'nobody';

        return self::filter($blueprint, $role);
    }

    /**
     * Filters a blueprint array recursively based on role/roles markers.
     *
     * The filter is applied to the following blueprint buckets:
     * - fields
     * - sections
     * - tabs
     * - columns
     *
     * All other blueprint keys are left untouched.
     */
    public static function filter(array $blueprint, string $currentRole): array
    {
        // Checks whether a blueprint node is allowed for the current role
        $roleAllows = function (array $node) use ($currentRole): bool {
            $specs = [];

            // role: admin | role: "!admin"
            if (isset($node['role']) && is_string($node['role']) && trim($node['role']) !== '') {
                $specs[] = trim($node['role']);
            }

            // roles: [...]
            if (isset($node['roles'])) {
                $roles = $node['roles'];

                if (is_string($roles) && trim($roles) !== '') {
                    $specs[] = trim($roles);
                } elseif (is_array($roles)) {
                    foreach ($roles as $r) {
                        if (is_string($r) && trim($r) !== '') {
                            $specs[] = trim($r);
                        }
                    }
                }
            }

            // No role restriction defined => allow
            if ($specs === []) {
                return true;
            }

            $allow = [];
            $deny  = [];

            foreach ($specs as $r) {
                if (str_starts_with($r, '!')) {
                    $deny[] = substr($r, 1);
                } else {
                    $allow[] = $r;
                }
            }

            // Deny rules always win
            if (in_array($currentRole, $deny, true)) {
                return false;
            }

            // If allow-list exists, role must be explicitly allowed
            if ($allow !== [] && !in_array($currentRole, $allow, true)) {
                return false;
            }

            return true;
        };


        // Recursively walks through blueprint buckets and removes disallowed nodes.
        $walk = function ($node) use (&$walk, $roleAllows) {
            if (!is_array($node)) {
                return $node;
            }

            // Only these buckets are part of the structural blueprint definition
            foreach (['fields', 'sections', 'tabs', 'columns'] as $bucket) {
                if (!isset($node[$bucket]) || !is_array($node[$bucket])) {
                    continue;
                }

                foreach ($node[$bucket] as $key => $config) {
                    // Skip non-array entries (e.g. references or strings)
                    if (!is_array($config)) {
                        continue;
                    }

                    // Remove node if role is not allowed
                    if (!$roleAllows($config)) {
                        unset($node[$bucket][$key]);
                        continue;
                    }

                    // Recurse into nested blueprint structures
                    $node[$bucket][$key] = $walk($config);
                }
            }

            // Remove role markers from the final blueprint output
            unset($node['role'], $node['roles']);

            return $node;
        };

        return $walk($blueprint);
    }
}
