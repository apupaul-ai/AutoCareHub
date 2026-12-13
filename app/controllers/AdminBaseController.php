<?php
/** Shared helpers for the admin portal controllers. */
abstract class AdminBaseController extends Controller
{
    protected function page(): int
    {
        return max(1, min(100000, (int) ($_GET['p'] ?? 1)));
    }

    /** Render a page inside the admin layout. */
    protected function adminView(string $view, array $data = []): void
    {
        $this->view($view, $data, 'admin');
    }

    protected function pagesFor(int $total): int
    {
        return max(1, (int) ceil($total / Admin::PER_PAGE));
    }

    protected function audit(int $adminId, string $action, ?int $targetId = null, ?string $label = null, ?string $details = null): void
    {
        (new Admin())->audit($adminId, $action, $targetId, $label, $details);
    }

    protected function validPassword(string $password, string $confirm, string $confirmKey = 'password_confirm'): array
    {
        $errors = [];
        if (strlen($password) < 8)       { $errors['password'] = 'Password must be at least 8 characters.'; }
        elseif (strlen($password) > 72)  { $errors['password'] = 'Password can be at most 72 characters.'; }
        if ($confirm !== $password)      { $errors[$confirmKey] = 'The two passwords do not match.'; }
        return $errors;
    }
}
