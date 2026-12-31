<?php

namespace RV\Auth;

/**
 * A login attempt, as assessed by LoginRateLimiter::begin()
 */
final class LoginAttempt
{
    /**
     * @param bool $refused The password must not be checked
     * @param int|null $id The ID of the stored attempt, null if it's not stored
     */
    public function __construct(
        public readonly bool $refused,
        public readonly ?int $id = null,
        public readonly string $usernameHash = '',
        public readonly string $ip = '',
    ) {}
}
