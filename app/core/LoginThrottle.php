<?php
/** Brute-force protection shared by the user and the admin login: 5 wrong passwords lock the form for 5 minutes. */
class LoginThrottle
{
    private const MAX_ATTEMPTS = 5;
    private const LOCK_SECONDS = 300;

    /** Seconds still locked (0 = not locked). */
    public static function remaining(): int
    {
        $a = $_SESSION['_login_fail'] ?? null;
        if (!$a || $a['count'] < self::MAX_ATTEMPTS) {
            return 0;
        }
        $left = self::LOCK_SECONDS - (time() - $a['last']);
        if ($left <= 0) {
            unset($_SESSION['_login_fail']);
            return 0;
        }
        return $left;
    }

    public static function fail(): void
    {
        $a = $_SESSION['_login_fail'] ?? ['count' => 0, 'last' => 0];
        $a['count']++;
        $a['last'] = time();
        $_SESSION['_login_fail'] = $a;
    }

    public static function clear(): void
    {
        unset($_SESSION['_login_fail']);
    }

    public static function message(int $seconds): string
    {
        $minutes = (int) ceil($seconds / 60);
        return "Too many failed attempts. Please try again in $minutes minute" . ($minutes === 1 ? '' : 's') . '.';
    }
}
