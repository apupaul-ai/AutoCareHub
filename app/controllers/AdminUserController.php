<?php
class AdminUserController extends AdminBaseController
{
    public function index(): void
    {
        $this->requireAdmin();
        $role   = (string) ($_GET['role'] ?? '');
        $status = (string) ($_GET['status'] ?? '');
        $q      = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100);
        $page   = $this->page();
        [$rows, $total] = (new Admin())->usersPage($role, $status, $q, $page);
        $this->adminView('admin/users/index', [
            'title' => 'Users', 'rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $this->pagesFor($total),
            'role' => in_array($role, ['user', 'admin'], true) ? $role : '',
            'status' => in_array($status, ['active', 'suspended'], true) ? $status : '',
            'q' => $q,
        ]);
    }

    public function show(int $id): void
    {
        $this->requireAdmin();
        $user = $this->target($id);
        $admin = new Admin();
        $this->adminView('admin/users/show', [
            'title'    => $user['name'],
            'u'        => $user,
            'summary'  => $admin->userSummary($id),
            'vehicles' => (new Vehicle())->allForUser($id),
            'isSelf'   => $id === Auth::id(),
            'lastAdmin' => $user['role'] === 'admin' && $user['status'] === 'active' && $admin->activeAdminCount() <= 1,
        ]);
    }

    public function suspend(int $id): void
    {
        $adminId = $this->requireAdmin();
        $this->verifyCsrf();
        $user = $this->target($id);
        $this->guard($adminId, $user, 'suspend');
        (new Admin())->setStatus($id, 'suspended');
        $this->audit($adminId, 'user_suspended', $id, $user['email']);
        Session::flash('success', $user['name'] . ' was suspended. They can no longer sign in.');
        $this->redirect('/admin/users/' . $id);
    }

    public function activate(int $id): void
    {
        $adminId = $this->requireAdmin();
        $this->verifyCsrf();
        $user = $this->target($id);
        (new Admin())->setStatus($id, 'active');
        $this->audit($adminId, 'user_activated', $id, $user['email']);
        Session::flash('success', $user['name'] . ' was activated.');
        $this->redirect('/admin/users/' . $id);
    }

    public function delete(int $id): void
    {
        $adminId = $this->requireAdmin();
        $this->verifyCsrf();
        $user = $this->target($id);
        $this->guard($adminId, $user, 'delete');
        (new Admin())->deleteUser($id);
        $this->audit($adminId, 'user_deleted', $id, $user['email'], 'Account and all its data were removed');
        Session::flash('success', 'The account ' . $user['email'] . ' and all its data were deleted.');
        $this->redirect('/admin/users');
    }

    /** Sets a random temporary password. It is shown once; the person must choose a new one at the next sign-in. */
    public function resetPassword(int $id): void
    {
        $adminId = $this->requireAdmin();
        $this->verifyCsrf();
        $user = $this->target($id);
        if ($id === $adminId) {
            Session::flash('error', 'Use "My Account" to change your own password.');
            $this->redirect('/admin/users/' . $id);
        }
        $temp = $this->temporaryPassword();
        (new Admin())->setTemporaryPassword($id, password_hash($temp, PASSWORD_DEFAULT));
        $this->audit($adminId, 'password_reset', $id, $user['email'], 'Temporary password issued');   // the password itself is never logged
        Session::flash('success', 'Temporary password for ' . $user['email'] . ': ' . $temp . '   (shown only once; they must change it at the next sign-in)');
        $this->redirect('/admin/users/' . $id);
    }

    // ---------------------------------------------------------------- new administrator
    public function newAdmin(): void
    {
        $this->requireAdmin();
        $this->adminView('admin/users/new_admin', ['title' => 'Add Administrator', 'old' => [], 'errors' => []]);
    }

    public function createAdmin(): void
    {
        $adminId = $this->requireAdmin();
        $this->verifyCsrf();
        $name     = trim(preg_replace('/\s+/u', ' ', (string) ($_POST['name'] ?? '')));
        $email    = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $confirm  = (string) ($_POST['password_confirm'] ?? '');

        $errors = [];
        if ($name === '')              { $errors['name'] = 'Please enter the name.'; }
        elseif (str_len($name) > 100)  { $errors['name'] = 'Name can be at most 100 characters.'; }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) { $errors['email'] = 'Enter a valid email address.'; }
        $errors += $this->validPassword($password, $confirm);
        $users = new User();
        if (!isset($errors['email']) && $users->findByEmail($email)) { $errors['email'] = 'An account with this email already exists.'; }

        if ($errors) {
            http_response_code(422);
            $this->adminView('admin/users/new_admin', ['title' => 'Add Administrator', 'old' => ['name' => $name, 'email' => $email], 'errors' => $errors]);
            return;
        }
        try {
            $newId = (new Admin())->createAdmin($name, $email, password_hash($password, PASSWORD_DEFAULT));
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? 0) === 1062) {
                http_response_code(422);
                $this->adminView('admin/users/new_admin', ['title' => 'Add Administrator', 'old' => ['name' => $name, 'email' => $email], 'errors' => ['email' => 'An account with this email already exists.']]);
                return;
            }
            throw $e;
        }
        $this->audit($adminId, 'admin_created', $newId, $email);
        Session::flash('success', 'Administrator ' . $email . ' was created. They must choose a new password at the first sign-in.');
        $this->redirect('/admin/users/' . $newId);
    }

    // ---------------------------------------------------------------- helpers
    private function target(int $id): array
    {
        $user = (new User())->findById($id);
        if (!$user) {
            $this->abort(404, 'User not found.');
        }
        return $user;
    }

    /** Safety rules: you cannot lock yourself out, and the last active administrator cannot be removed. */
    private function guard(int $adminId, array $user, string $what): void
    {
        $back = '/admin/users/' . $user['id'];
        if ((int) $user['id'] === $adminId) {
            Session::flash('error', 'You cannot ' . $what . ' your own account.');
            $this->redirect($back);
        }
        if ($user['role'] === 'admin' && $user['status'] === 'active' && (new Admin())->activeAdminCount() <= 1) {
            Session::flash('error', 'You cannot ' . $what . ' the last active administrator.');
            $this->redirect($back);
        }
    }

    private function temporaryPassword(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';   // no look-alike characters (0/O, 1/l/I)
        $out = '';
        for ($i = 0; $i < 12; $i++) {
            $out .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        return $out;
    }
}
