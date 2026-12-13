<?php $query = ['q' => $q, 'role' => $role, 'status' => $status]; ?>
<div class="page-head">
  <form method="get" action="<?= e(url('/admin/users')) ?>" class="filter-bar" role="search">
    <label for="q" class="sr-only">Search</label>
    <input type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Search name or email" maxlength="100" class="search-input">
    <label for="role" class="sr-only">Role</label>
    <select id="role" name="role">
      <option value="">All roles</option>
      <option value="user" <?= $role === 'user' ? 'selected' : '' ?>>Users</option>
      <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Administrators</option>
    </select>
    <label for="status" class="sr-only">Status</label>
    <select id="status" name="status">
      <option value="">Any status</option>
      <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
      <option value="suspended" <?= $status === 'suspended' ? 'selected' : '' ?>>Suspended</option>
    </select>
    <button type="submit" class="btn btn-light"><?= icon('search', 16) ?> Filter</button>
    <?php if ($q !== '' || $role !== '' || $status !== ''): ?><a class="btn btn-light" href="<?= e(url('/admin/users')) ?>">Clear</a><?php endif; ?>
  </form>
  <a class="btn btn-primary" href="<?= e(url('/admin/users/new-admin')) ?>"><?= icon('plus', 18) ?> Add administrator</a>
</div>
<p class="muted"><?= (int) $total ?> account<?= $total === 1 ? '' : 's' ?> found</p>

<?php if (!$rows): ?>
  <div class="card empty-state"><h2>No accounts match</h2><p class="muted">Try a different search or clear the filters.</p></div>
<?php else: ?>
<div class="card card-flush"><div class="table-wrap"><table>
  <thead><tr><th>Name</th><th>Role</th><th>Status</th><th class="r">Vehicles</th><th class="r">Services</th><th>Joined</th><th>Last sign-in</th><th class="r">Action</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><a class="row-title" href="<?= e(url('/admin/users/' . $r['id'])) ?>"><?= e($r['name']) ?></a><div class="muted small"><?= e($r['email']) ?></div></td>
      <td><span class="badge badge-role-<?= e($r['role']) ?>"><?= $r['role'] === 'admin' ? 'Admin' : 'User' ?></span></td>
      <td><span class="badge badge-status-<?= e($r['status']) ?>"><?= $r['status'] === 'active' ? 'Active' : 'Suspended' ?></span></td>
      <td class="r"><?= e($r['vehicle_count']) ?></td>
      <td class="r"><?= e($r['service_count']) ?></td>
      <td class="nowrap"><?= e(date('j M Y', strtotime($r['created_at']))) ?></td>
      <td class="nowrap"><?= $r['last_login_at'] ? e(date('j M Y', strtotime($r['last_login_at']))) : '<span class="muted">never</span>' ?></td>
      <td class="r"><a class="btn btn-light btn-sm" href="<?= e(url('/admin/users/' . $r['id'])) ?>"><?= icon('eye', 16) ?> View</a></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div></div>
<?php require APP_PATH . '/views/partials/pager.php'; ?>
<?php endif; ?>
