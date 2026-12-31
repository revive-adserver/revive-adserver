<?php

namespace RV\Auth;

/**
 * A login attempt, as assessed by LoginRateLimiter::begin()
 */
final readonly class LoginAttempt
{
    /**
     * @param bool $refused The password must not be checked
     * @param int|null $id The ID of the stored attempt, null if it's not stored
     */
    public function __construct(
        public bool $refused,
        public ?int $id = null,
        public string $usernameHash = '',
        public string $ip = '',
    ) {}
}
