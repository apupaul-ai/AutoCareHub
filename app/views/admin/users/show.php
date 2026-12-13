<a class="back-link" href="<?= e(url('/admin/users')) ?>">‹ All users</a>
<div class="card">
  <div class="user-head">
    <span class="avatar avatar-lg"><?= e(initial($u['name'])) ?></span>
    <div class="user-head-text">
      <h2 class="vehicle-name"><?= e($u['name']) ?></h2>
      <div class="muted"><?= e($u['email']) ?></div>
      <div class="badge-row">
        <span class="badge badge-role-<?= e($u['role']) ?>"><?= $u['role'] === 'admin' ? 'Administrator' : 'User' ?></span>
        <span class="badge badge-status-<?= e($u['status']) ?>"><?= $u['status'] === 'active' ? 'Active' : 'Suspended' ?></span>
        <?php if ($isSelf): ?><span class="badge badge-role-user">This is you</span><?php endif; ?>
        <?php if ($u['must_change_password']): ?><span class="badge badge-due-soon">Must change password</span><?php endif; ?>
      </div>
    </div>
  </div>
  <dl class="info-grid">
    <div><dt>Phone</dt><dd><?= $u['phone'] ? e($u['phone']) : '<span class="muted">not set</span>' ?></dd></div>
    <div><dt>Joined</dt><dd><?= e(date('j M Y', strtotime($u['created_at']))) ?></dd></div>
    <div><dt>Last sign-in</dt><dd><?= $u['last_login_at'] ? e(date('j M Y, H:i', strtotime($u['last_login_at']))) : 'never' ?></dd></div>
    <div><dt>Account ID</dt><dd>#<?= e($u['id']) ?></dd></div>
  </dl>
</div>

<div class="stat-grid-4">
  <div class="stat-card"><span class="stat-label">Vehicles</span><span class="stat-num"><?= e($summary['vehicles']) ?></span></div>
  <div class="stat-card"><span class="stat-label">Service records</span><span class="stat-num"><?= e($summary['services']) ?></span></div>
  <div class="stat-card"><span class="stat-label">Open reminders</span><span class="stat-num"><?= e($summary['open_reminders']) ?></span></div>
  <div class="stat-card"><span class="stat-label">Total spent</span><span class="stat-num"><?= e(money($summary['spent'])) ?></span></div>
</div>

<div class="card">
  <h2>Account actions</h2>
  <?php if ($isSelf): ?>
    <p class="muted">This is your own account. Use <a href="<?= e(url('/admin/account')) ?>">My Account</a> to change your password. You cannot suspend or delete yourself.</p>
  <?php else: ?>
    <?php if ($lastAdmin): ?><p class="muted">This is the last active administrator, so it cannot be suspended or deleted.</p><?php endif; ?>
    <div class="action-row">
      <?php if ($u['status'] === 'active'): ?>
        <form method="post" action="<?= e(url('/admin/users/' . $u['id'] . '/suspend')) ?>" class="inline-form"
              data-confirm="Suspend <?= e($u['name']) ?>? They will be signed out and cannot sign in until you activate the account again.">
          <?= Csrf::field() ?><button type="submit" class="btn btn-light"><?= icon('ban', 16) ?> Suspend account</button>
        </form>
      <?php else: ?>
        <form method="post" action="<?= e(url('/admin/users/' . $u['id'] . '/activate')) ?>" class="inline-form">
          <?= Csrf::field() ?><button type="submit" class="btn btn-primary"><?= icon('check', 16) ?> Activate account</button>
        </form>
      <?php endif; ?>
      <form method="post" action="<?= e(url('/admin/users/' . $u['id'] . '/reset-password')) ?>" class="inline-form"
            data-confirm="Create a temporary password for <?= e($u['name']) ?>? Their current password will stop working.">
        <?= Csrf::field() ?><button type="submit" class="btn btn-light"><?= icon('key', 16) ?> Reset password</button>
      </form>
      <form method="post" action="<?= e(url('/admin/users/' . $u['id'] . '/delete')) ?>" class="inline-form"
            data-confirm="Permanently delete <?= e($u['email']) ?> and ALL their vehicles, service records and reminders? This cannot be undone.">
        <?= Csrf::field() ?><button type="submit" class="btn btn-danger"><?= icon('trash', 16) ?> Delete account</button>
      </form>
    </div>
  <?php endif; ?>
</div>

<div class="card card-flush">
  <div class="section-head"><h2>Vehicles</h2></div>
  <?php if (!$vehicles): ?>
    <p class="muted section-empty">This account has no vehicles.</p>
  <?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Vehicle</th><th>Registration</th><th>Type</th><th class="r">Mileage</th><th class="r">Services</th><th class="r">Spent</th></tr></thead>
    <tbody>
    <?php foreach ($vehicles as $v): ?>
      <tr>
        <td><strong><?= e($v['brand'] . ' ' . $v['model']) ?></strong><div class="muted small"><?= e($v['manufacturing_year']) ?></div></td>
        <td><span class="plate"><?= e($v['registration_number']) ?></span></td>
        <td><?= e($v['vehicle_type']) ?></td>
        <td class="r nowrap"><?= e(number_format((int) $v['current_mileage'])) ?> km</td>
        <td class="r"><?= e($v['service_count']) ?></td>
        <td class="r nowrap num-strong"><?= e(money($v['total_cost'])) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</div>
<p class="muted small">For privacy, administrators see account details, vehicles and totals. Service notes and reminders are not shown here.</p>
