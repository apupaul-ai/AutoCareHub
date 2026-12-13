<?php
class AuthController extends Controller
{
    // A real bcrypt hash of a random string. Used when the email does not exist so that
    // the response takes the same time and attackers cannot discover which emails are registered.
    private const DUMMY_HASH = '$2y$10$KrIsKs95JYXkf0gXEBeQbebn5gLO4UTVn6dDtKvpBSgPnA5UVUgHa';

    // ---------- Register ----------
    public function showRegister(): void
    {
        $this->requireGuest();
        $this->view('auth/register', ['title' => 'Create account', 'old' => [], 'errors' => []]);
    }

    public function register(): void
    {
        $this->requireGuest();
        $this->verifyCsrf();

        $name     = trim((string) ($_POST['name'] ?? ''));
        $email    = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $confirm  = (string) ($_POST['password_confirm'] ?? '');

        $errors = [];
        $nameLength = str_len($name);
        if ($name === '')           { $errors['name'] = 'Please enter your name.'; }
        elseif ($nameLength > 100)  { $errors['name'] = 'Name can be at most 100 characters.'; }

        if ($email === '')                                                   { $errors['email'] = 'Please enter your email address.'; }
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) { $errors['email'] = 'Enter a valid email address.'; }

        if (strlen($password) < 8)       { $errors['password'] = 'Password must be at least 8 characters.'; }
        elseif (strlen($password) > 72)  { $errors['password'] = 'Password can be at most 72 characters.'; }   // bcrypt limit

        if ($confirm !== $password) { $errors['password_confirm'] = 'The two passwords do not match.'; }

        $users = new User();
        if (!isset($errors['email']) && $users->findByEmail($email)) {
            $errors['email'] = 'An account with this email already exists.';
        }

        if ($errors) {
            http_response_code(422);
            $this->view('auth/register', ['title' => 'Create account', 'old' => ['name' => $name, 'email' => $email], 'errors' => $errors]);
            return;
        }

        try {
            $id = $users->create($name, $email, password_hash($password, PASSWORD_DEFAULT));
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? 0) === 1062) {   // two people registering the same email at the same moment
                http_response_code(422);
                $this->view('auth/register', ['title' => 'Create account', 'old' => ['name' => $name, 'email' => $email],
                    'errors' => ['email' => 'An account with this email already exists.']]);
                return;
            }
            throw $e;
        }

        Auth::login(['id' => $id, 'name' => $name, 'role' => 'user']);
        $users->touchLogin($id);
        Session::flash('success', 'Welcome to ' . APP_NAME . ', ' . $name . '! Your account is ready.');
        $this->redirect('/dashboard');
    }

    // ---------- Login ----------
    public function showLogin(): void
    {
        $this->requireGuest();
        $this->view('auth/login', ['title' => 'Log in', 'old' => [], 'errors' => []]);
    }

    public function login(): void
    {
        $this->requireGuest();
        $this->verifyCsrf();

        $email    = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');

        $wait = LoginThrottle::remaining();
        if ($wait > 0) {
            http_response_code(429);
            $this->view('auth/login', ['title' => 'Log in', 'old' => ['email' => $email],
                'errors' => ['form' => LoginThrottle::message($wait)]]);
            return;
        }

        $users = new User();
        $user  = $users->findByEmail($email);
        $valid = password_verify($password, $user['password_hash'] ?? self::DUMMY_HASH) && $user !== null;

        if (!$valid) {
            LoginThrottle::fail();
            http_response_code(401);
            $this->view('auth/login', ['title' => 'Log in', 'old' => ['email' => $email],
                'errors' => ['form' => 'Invalid email or password.']]);   // same message for both cases on purpose
            return;
        }

        // The password is right: now check which portal this account belongs to, and whether it is allowed in
        if ($user['status'] !== 'active') {
            http_response_code(403);
            $this->view('auth/login', ['title' => 'Log in', 'old' => ['email' => $email],
                'errors' => ['form' => 'This account is suspended. Please contact the administrator.']]);
            return;
        }
        if ($user['role'] === 'admin') {
            http_response_code(403);
            $this->view('auth/login', ['title' => 'Log in', 'old' => ['email' => $email],
                'errors' => ['form' => 'This is the user sign-in. Administrators sign in on the admin portal.']]);
            return;
        }

        // Upgrade old hashes automatically if PHP's default algorithm/cost changed
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $users->updatePasswordHash((int) $user['id'], password_hash($password, PASSWORD_DEFAULT));
        }

        LoginThrottle::clear();
        Auth::login($user);
        $users->touchLogin((int) $user['id']);
        $this->redirect('/dashboard');
    }

    // ---------- Logout (POST + CSRF, so another site cannot log you out) ----------
    public function logout(): void
    {
        $this->verifyCsrf();
        $wasAdmin = Auth::isAdmin();
        Auth::logout();
        Session::flash('success', 'You have been logged out.');
        $this->redirect($wasAdmin ? '/admin/login' : '/login');
    }
}
