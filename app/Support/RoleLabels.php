<?php

namespace App\Support;

use App\Models\Product;
use App\Models\User;

/**
 * What the Account Manager and Account Executive roles are called on a
 * lead. NFS calls them Funding Manager and Funding Specialist; every
 * other product keeps the role names. Only the wording changes - the
 * roles, their ids and their permissions are the same.
 *
 * Used wherever a lead's page, history, logs, notifications or error
 * messages name one of the two roles (see Lead::amLabel() / aeLabel() /
 * roleLabel() / relabel()). Places not tied to one lead - the header,
 * profile, Users page, dashboards - keep the role names.
 */
final class RoleLabels
{
    public const ACCOUNT_MANAGER = 'Account Manager';

    public const ACCOUNT_EXECUTIVE = 'Account Executive';

    /**
     * Role name => what the product calls it. The "an ..." forms keep
     * the article right in apply() (strtr() matches the longest first).
     */
    private const RENAMED = [
        Product::NFS_ID => [
            self::ACCOUNT_MANAGER => 'Funding Manager',
            self::ACCOUNT_EXECUTIVE => 'Funding Specialist',
            'an Account Manager' => 'a Funding Manager',
            'an Account Executive' => 'a Funding Specialist',
            'An Account Manager' => 'A Funding Manager',
            'An Account Executive' => 'A Funding Specialist',
            // The short form, in stage / history / notification wording.
            'Sent Back to AE' => 'Sent Back to Funding Specialist',
            'by AE' => 'by Funding Specialist',
            'the AE' => 'the Funding Specialist',
        ],
    ];

    public static function accountManager(?int $productId): string
    {
        return self::RENAMED[(int) $productId][self::ACCOUNT_MANAGER] ?? self::ACCOUNT_MANAGER;
    }

    public static function accountExecutive(?int $productId): string
    {
        return self::RENAMED[(int) $productId][self::ACCOUNT_EXECUTIVE] ?? self::ACCOUNT_EXECUTIVE;
    }

    /**
     * The user's role name as the product calls it (null when the user
     * has no role).
     */
    public static function forUser(?User $user, ?int $productId): ?string
    {
        $name = $user?->role?->name;

        if ($user && $user->isManager()) {
            return self::accountManager($productId);
        }

        if ($user && $user->isAe()) {
            return self::accountExecutive($productId);
        }

        return $name;
    }

    /**
     * The user's own role name where no lead is in view (the dashboard):
     * an Account Executive whose only product is NFS is a Funding
     * Specialist; with any other product assigned (alone or alongside
     * NFS) they stay an Account Executive.
     */
    public static function forUserOwnProducts(?User $user): ?string
    {
        if (!$user) {
            return null;
        }

        if ($user->isAe()) {
            $products = array_values(array_unique(array_map('intval', $user->product_id ?? [])));

            if ($products === [Product::NFS_ID]) {
                return self::accountExecutive(Product::NFS_ID);
            }
        }

        return $user->role?->name;
    }

    /**
     * Rewords a sentence or label for the product - "Account Manager(s)"
     * and "Account Executive(s)" become the product's own names. Text
     * for any other product comes back unchanged.
     */
    public static function apply(?string $text, ?int $productId): ?string
    {
        $renamed = self::RENAMED[(int) $productId] ?? null;

        if ($text === null || $text === '' || !$renamed) {
            return $text;
        }

        return strtr($text, $renamed);
    }
}
