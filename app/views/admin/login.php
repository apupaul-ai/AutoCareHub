<div class="admin-login">
  <div class="admin-login-head">
    <span class="mark mark-lg"><?= icon('shield', 28) ?></span>
    <h1>Administrator sign in</h1>
    <p>This area is for <?= e(APP_NAME) ?> administrators only.</p>
  </div>
  <?php if ($f = Session::pullFlash()): foreach ($f as $m): ?><div class="alert alert-<?= e($m['type']) ?>"><?= e($m['message']) ?></div><?php endforeach; endif; ?>
  <?php if (isset($errors['form'])): ?><div class="alert alert-error" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>
  <form method="post" action="<?= e(url('/admin/login')) ?>" novalidate>
    <?= Csrf::field() ?>
    <label for="email">Email
      <input type="email" id="email" name="email" value="<?= e($old['email'] ?? '') ?>" maxlength="150" required autofocus autocomplete="username">
    </label>
    <label for="password">Password
      <input type="password" id="password" name="password" maxlength="72" required autocomplete="current-password">
    </label>
    <button type="submit" class="btn btn-primary btn-block">Sign in</button>
  </form>
  <p class="admin-login-foot"><a href="<?= e(url('/')) ?>">‹ Back to the website</a></p>
</div>
