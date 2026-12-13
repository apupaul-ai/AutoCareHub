<?php
/** Who is logged in, and in which portal (user or admin)? Login state lives in the server-side session. */
class Auth
{
    // A real bcrypt hash of a random string: checked when the email is unknown, so timing does not reveal which emails exist.
    public const DUMMY_HASH = '$2y$10$KrIsKs95JYXkf0gXEBeQbebn5gLO4UTVn6dDtKvpBSgPnA5UVUgHa';

    private static ?array $fresh = null;     // role/status read from the database during this request

    /** Call right after the password was verified (or the account was created). */
    public static function login(array $user): void
    {
        session_regenerate_id(true);          // new session ID => prevents session fixation
        unset($_SESSION['_csrf']);            // fresh CSRF token for the logged-in session
        $_SESSION['user_id']   = (int) $user['id'];
        $_SESSION['user_name'] = (string) $user['name'];
        $_SESSION['role']      = (string) ($user['role'] ?? 'user');
        self::$fresh = null;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        self::$fresh = null;
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        Session::start();                     // new empty session (needed for the "logged out" flash message)
        session_regenerate_id(true);
    }

    public static function check(): bool
    {
        return !empty($_SESSION['user_id']);
    }

    public static function id(): ?int
    {
        return self::check() ? (int) $_SESSION['user_id'] : null;
    }

    public static function name(): ?string
    {
        return self::check() ? (string) ($_SESSION['user_name'] ?? '') : null;
    }

    public static function isAdmin(): bool
    {
        return self::check() && ($_SESSION['role'] ?? 'user') === 'admin';
    }

    /**
     * Re-check the account in the database on every protected request.
     * A deleted or suspended account is logged out immediately; a changed role takes effect at once.
     */
    public static function refresh(): bool
    {
        if (!self::check()) {
            return false;
        }
        if (self::$fresh === null) {
            self::$fresh = (new User())->findAuth(self::id()) ?: [];
        }
        $u = self::$fresh;
        if (!$u || $u['status'] !== 'active') {
            self::logout();
            Session::flash('error', 'Your account is not active. Please contact the administrator.');
            return false;
        }
        $_SESSION['role']      = $u['role'];
        $_SESSION['user_name'] = $u['name'];
        return true;
    }

    /** True when the account must pick a new password before doing anything else. */
    public static function mustChangePassword(): bool
    {
        return (bool) (self::$fresh['must_change_password'] ?? false);
    }
}
