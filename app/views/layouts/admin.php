<?php
// Layout of the ADMIN portal: its own sidebar, colours and badge. Normal users never see it.
$adminName = $_SESSION['user_name'] ?? 'Admin';
$navItems = [
    ['/admin',               'dashboard', 'Dashboard'],
    ['/admin/users',         'users',     'Users'],
    ['/admin/vehicles',      'car',       'All Vehicles'],
    ['/admin/service-types', 'tag',       'Service Types'],
    ['/admin/activity',      'clock',     'Activity Log'],
    ['/admin/account',       'user',      'My Account'],
];
$isActive = fn(string $p): bool => $p === '/admin' ? current_path() === '/admin' : (current_path() === $p || str_starts_with(current_path(), $p . '/'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title><?= e($title ?? 'Admin') ?> · <?= e(APP_NAME) ?> Admin</title>
  <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="admin-body" data-base-url="<?= e(BASE_URL) ?>" data-api-base="<?= e(API_URL) ?>" data-login-url="<?= e(url('/admin/login')) ?>">
<div class="app">
  <aside class="sidebar" id="sidebar" aria-label="Admin navigation">
    <a class="brand" href="<?= e(url('/admin')) ?>"><span class="mark"><?= icon('shield') ?></span><span><?= e(APP_NAME) ?><small class="brand-sub">Admin portal</small></span></a>
    <nav class="side-nav">
      <?php foreach ($navItems as [$path, $ic, $label]): ?>
        <a href="<?= e(url($path)) ?>" class="<?= $isActive($path) ? 'active' : '' ?>"<?= $isActive($path) ? ' aria-current="page"' : '' ?>><?= icon($ic) ?><span><?= e($label) ?></span></a>
      <?php endforeach; ?>
    </nav>
    <form method="post" action="<?= e(url('/logout')) ?>" class="side-foot">
      <?= Csrf::field() ?>
      <button type="submit" class="side-logout"><?= icon('logout') ?><span>Log out</span></button>
    </form>
  </aside>
  <div class="scrim" id="scrim"></div>

  <div class="main">
    <header class="topbar">
      <button type="button" class="icon-btn menu-btn" id="menu-btn" aria-label="Open menu" aria-controls="sidebar" aria-expanded="false"><?= icon('menu', 22) ?></button>
      <h1 class="page-title"><?= e($title ?? '') ?></h1>
      <span class="role-chip">Administrator</span>
      <div class="top-user">
        <span class="avatar"><?= e(initial($adminName)) ?></span>
        <span class="top-user-name"><?= e($adminName) ?></span>
      </div>
    </header>
    <main class="page">
      <?php require APP_PATH . '/views/partials/flash.php'; ?>
      <?= $content ?>
    </main>
  </div>
</div>
<script src="<?= e(asset('js/app.js')) ?>"></script>
<?php foreach (($pageScripts ?? []) as $script): ?>
<script src="<?= e(asset('js/' . $script)) ?>"></script>
<?php endforeach; ?>
</body>
</html>
