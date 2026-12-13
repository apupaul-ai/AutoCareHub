<?php
$err = fn(string $k): string => isset($errors[$k]) ? '<span class="field-error">' . e($errors[$k]) . '</span>' : '';
$cls = fn(string $k): string => isset($errors[$k]) ? ' class="invalid" aria-invalid="true"' : '';
?>
<a class="back-link" href="<?= e(url('/admin/users')) ?>">‹ All users</a>
<div class="card form-card">
  <p class="muted">The new administrator signs in at the admin portal and must choose their own password at the first sign-in.</p>
  <form method="post" action="<?= e(url('/admin/users/new-admin')) ?>" novalidate>
    <?= Csrf::field() ?>
    <div class="form-grid">
      <label for="name">Full name
        <input type="text" id="name" name="name" value="<?= e($old['name'] ?? '') ?>" maxlength="100" required autofocus<?= $cls('name') ?>><?= $err('name') ?>
      </label>
      <label for="email">Email
        <input type="email" id="email" name="email" value="<?= e($old['email'] ?? '') ?>" maxlength="150" required<?= $cls('email') ?>><?= $err('email') ?>
      </label>
      <label for="password">Temporary password <span class="hint">at least 8 characters</span>
        <input type="password" id="password" name="password" minlength="8" maxlength="72" required autocomplete="new-password"<?= $cls('password') ?>><?= $err('password') ?>
      </label>
      <label for="password_confirm">Confirm password
        <input type="password" id="password_confirm" name="password_confirm" minlength="8" maxlength="72" required autocomplete="new-password"<?= $cls('password_confirm') ?>><?= $err('password_confirm') ?>
      </label>
    </div>
    <div class="form-actions">
      <button type="submit" class="btn btn-primary">Create administrator</button>
      <a class="btn btn-light" href="<?= e(url('/admin/users')) ?>">Cancel</a>
    </div>
  </form>
</div>
