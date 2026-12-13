<?php
$err = fn(array $e, string $k): string => isset($e[$k]) ? '<span class="field-error">' . e($e[$k]) . '</span>' : '';
$cls = fn(array $e, string $k): string => isset($e[$k]) ? ' class="invalid" aria-invalid="true"' : '';
?>
<?php if ($forced): ?>
  <div class="alert alert-info" role="status"><strong>Choose a new password.</strong> You are using a temporary password, so you must change it before you can use the admin portal.</div>
<?php endif; ?>
<div class="grid-2 profile-grid">
  <div class="card">
    <h2>Your details</h2>
    <form method="post" action="<?= e(url('/admin/account')) ?>" novalidate>
      <?= Csrf::field() ?>
      <label for="name">Full name
        <input type="text" id="name" name="name" value="<?= e($values['name']) ?>" maxlength="100" required<?= $cls($profileErrors, 'name') ?>><?= $err($profileErrors, 'name') ?>
      </label>
      <label for="email">Email <span class="hint">cannot be changed</span>
        <input type="email" id="email" value="<?= e($user['email']) ?>" disabled>
      </label>
      <button type="submit" class="btn btn-primary">Save changes</button>
    </form>
  </div>
  <div class="card">
    <h2>Change password</h2>
    <form method="post" action="<?= e(url('/admin/account/password')) ?>" novalidate>
      <?= Csrf::field() ?>
      <label for="current_password">Current password
        <input type="password" id="current_password" name="current_password" maxlength="72" required autocomplete="current-password"<?= $cls($passwordErrors, 'current_password') ?>><?= $err($passwordErrors, 'current_password') ?>
      </label>
      <label for="new_password">New password <span class="hint">at least 8 characters</span>
        <input type="password" id="new_password" name="new_password" minlength="8" maxlength="72" required autocomplete="new-password"<?= $cls($passwordErrors, 'new_password') ?>><?= $err($passwordErrors, 'new_password') ?>
      </label>
      <label for="new_password_confirm">Confirm new password
        <input type="password" id="new_password_confirm" name="new_password_confirm" minlength="8" maxlength="72" required autocomplete="new-password"<?= $cls($passwordErrors, 'new_password_confirm') ?>><?= $err($passwordErrors, 'new_password_confirm') ?>
      </label>
      <button type="submit" class="btn btn-primary">Change password</button>
    </form>
  </div>
</div>
