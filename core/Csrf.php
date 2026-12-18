<?php
declare(strict_types=1);

namespace Portal\Core;

final class Csrf
{
    public static function token(): string
    {
        Session::start();
        if (!isset($_SESSION['portal_csrf']) || !is_string($_SESSION['portal_csrf'])) {
            $_SESSION['portal_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['portal_csrf'];
    }

    public static function validate(?string $token): void
    {
        if ($token === null || !hash_equals(self::token(), $token)) {
            throw new HttpException(419, 'Invalid or expired CSRF token.');
        }
    }
}
