<?php
/** Sign-in for administrators only. Ordinary users cannot sign in here, and administrators cannot sign in on /login. */
class AdminAuthController extends Controller
{
    public function showLogin(): void
    {
        $this->requireGuest();
        $this->view('admin/login', ['title' => 'Admin sign in', 'old' => [], 'errors' => []], 'admin_public');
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
            $this->view('admin/login', ['title' => 'Admin sign in', 'old' => ['email' => $email], 'errors' => ['form' => LoginThrottle::message($wait)]], 'admin_public');
            return;
        }

        $users = new User();
        $user  = $users->findByEmail($email);
        // A correct password of an ordinary user is treated exactly like a wrong password: no hint that the account exists.
        $valid = password_verify($password, $user['password_hash'] ?? Auth::DUMMY_HASH) && $user !== null && $user['role'] === 'admin';
        if (!$valid) {
            LoginThrottle::fail();
            http_response_code(401);
            $this->view('admin/login', ['title' => 'Admin sign in', 'old' => ['email' => $email], 'errors' => ['form' => 'Invalid email or password.']], 'admin_public');
            return;
        }
        if ($user['status'] !== 'active') {
            http_response_code(403);
            $this->view('admin/login', ['title' => 'Admin sign in', 'old' => ['email' => $email], 'errors' => ['form' => 'This administrator account is suspended.']], 'admin_public');
            return;
        }

        LoginThrottle::clear();
        Auth::login($user);
        $users->touchLogin((int) $user['id']);
        (new Admin())->audit((int) $user['id'], 'admin_login', (int) $user['id'], $user['email']);
        $this->redirect('/admin');
    }
}
