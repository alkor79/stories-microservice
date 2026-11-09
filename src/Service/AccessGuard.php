<?php

namespace App\Service;

use Symfony\Component\HttpFoundation\Request;

/**
 * Answers who the caller is allowed to act as, based on the role set by
 * InternalTokenSubscriber. The acting user id is whatever the trusted backend
 * sends, so the backend must take it from its session, never from client input.
 */
class AccessGuard
{
    public const ROLE_ATTRIBUTE = '_internal_role';
    public const ROLE_ADMIN = 'admin';
    public const ROLE_USER = 'user';
    public const ACTING_USER_HEADER = 'X-Acting-User-Id';

    public function isAdmin(Request $request): bool
    {
        return self::ROLE_ADMIN === $request->attributes->get(self::ROLE_ATTRIBUTE);
    }

    /**
     * The admin id to record, or 0 when the caller does not hold the admin token.
     */
    public function adminId(Request $request, ?array $data): int
    {
        return $this->isAdmin($request) ? $this->positiveInt($data['created_by_admin'] ?? null) : 0;
    }

    /**
     * The user id the caller acts for (body user_id, else header), or 0 if absent or invalid.
     */
    public function actingUserId(Request $request, ?array $data = null): int
    {
        return $this->positiveInt($data['user_id'] ?? $request->headers->get(self::ACTING_USER_HEADER));
    }

    /**
     * Repository owner filter: null for admins (no filter), otherwise the acting user id.
     * Callers must refuse the request when this returns 0.
     */
    public function ownerFilter(Request $request, ?array $data): ?int
    {
        return $this->isAdmin($request) ? null : $this->actingUserId($request, $data);
    }

    public function canAccess(Request $request, ?array $data, ?int $ownerId): bool
    {
        if ($this->isAdmin($request)) {
            return true;
        }

        $actingUser = $this->actingUserId($request, $data);

        return $actingUser > 0 && $actingUser === $ownerId;
    }

    private function positiveInt(mixed $value): int
    {
        return is_numeric($value) && (int) $value > 0 ? (int) $value : 0;
    }
}
