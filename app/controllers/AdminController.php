<?php
class AdminController extends AdminBaseController
{
    /** Shell page; public/js/admin.js loads GET /api/admin/stats with the Fetch API. */
    public function dashboard(): void
    {
        $this->requireAdmin();
        $this->adminView('admin/dashboard', ['title' => 'Admin Dashboard']);
    }

    public function vehicles(): void
    {
        $this->requireAdmin();
        $q = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100);
        $page = $this->page();
        [$rows, $total] = (new Admin())->vehiclesPage($q, $page);
        $this->adminView('admin/vehicles', ['title' => 'All Vehicles', 'rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $this->pagesFor($total), 'q' => $q]);
    }

    public function activity(): void
    {
        $this->requireAdmin();
        $page = $this->page();
        [$rows, $total] = (new Admin())->auditPage($page);
        $this->adminView('admin/activity', ['title' => 'Activity Log', 'rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $this->pagesFor($total)]);
    }

    // ---------------------------------------------------------------- own account
    public function account(): void
    {
        $adminId = $this->requireAdmin();
        $this->renderAccount($adminId, [], [], []);
    }

    public function updateAccount(): void
    {
        $adminId = $this->requireAdmin();
        $this->verifyCsrf();
        $name = trim(preg_replace('/\s+/u', ' ', (string) ($_POST['name'] ?? '')));
        $errors = [];
        if ($name === '')              { $errors['name'] = 'Please enter your name.'; }
        elseif (str_len($name) > 100)  { $errors['name'] = 'Name can be at most 100 characters.'; }
        if ($errors) {
            http_response_code(422);
            $this->renderAccount($adminId, ['name' => $name], $errors, []);
            return;
        }
        $user = (new User())->findById($adminId);
        (new User())->updateProfile($adminId, $name, $user['phone'] === null ? null : (string) $user['phone']);
        $_SESSION['user_name'] = $name;
        Session::flash('success', 'Account updated.');
        $this->redirect('/admin/account');
    }

    public function changePassword(): void
    {
        $adminId = $this->requireAdmin();
        $this->verifyCsrf();
        $current = (string) ($_POST['current_password'] ?? '');
        $new     = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['new_password_confirm'] ?? '');

        $errors = [];
        $hash = (new User())->passwordHash($adminId);
        if (!$hash || !password_verify($current, $hash)) { $errors['current_password'] = 'Your current password is incorrect.'; }
        if (strlen($new) < 8)       { $errors['new_password'] = 'New password must be at least 8 characters.'; }
        elseif (strlen($new) > 72)  { $errors['new_password'] = 'New password can be at most 72 characters.'; }
        elseif ($new === $current)  { $errors['new_password'] = 'Choose a password different from the current one.'; }
        if ($confirm !== $new)      { $errors['new_password_confirm'] = 'The two passwords do not match.'; }
        if ($errors) {
            http_response_code(422);
            $this->renderAccount($adminId, [], [], $errors);
            return;
        }
        (new User())->changePassword($adminId, password_hash($new, PASSWORD_DEFAULT));
        session_regenerate_id(true);
        $this->audit($adminId, 'password_changed', $adminId, Auth::name());
        Session::flash('success', 'Password changed.');
        $this->redirect('/admin');
    }

    private function renderAccount(int $adminId, array $values, array $profileErrors, array $passwordErrors): void
    {
        $user = (new User())->findById($adminId);
        $this->adminView('admin/account', [
            'title' => 'My Account', 'user' => $user,
            'values' => $values + ['name' => $user['name']],
            'profileErrors' => $profileErrors, 'passwordErrors' => $passwordErrors,
            'forced' => (bool) $user['must_change_password'],
        ]);
    }
}
