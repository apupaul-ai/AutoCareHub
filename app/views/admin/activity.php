<?php
$query = [];
$labels = ['admin_login' => 'Signed in', 'user_suspended' => 'Suspended an account', 'user_activated' => 'Activated an account', 'user_deleted' => 'Deleted an account',
           'password_reset' => 'Reset a password', 'password_changed' => 'Changed own password', 'admin_created' => 'Created an administrator',
           'type_created' => 'Added a service type', 'type_updated' => 'Edited a service type', 'type_deleted' => 'Deleted a service type'];
?>
<p class="muted"><?= (int) $total ?> recorded action<?= $total === 1 ? '' : 's' ?>. Passwords are never written to this log.</p>
<?php if (!$rows): ?>
  <div class="card empty-state"><h2>No activity yet</h2></div>
<?php else: ?>
<div class="card card-flush"><div class="table-wrap"><table>
  <thead><tr><th>When</th><th>Administrator</th><th>Action</th><th>Target</th><th>Details</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td class="nowrap"><?= e(date('j M Y, H:i', strtotime($r['created_at']))) ?></td>
      <td><?= $r['admin_name'] ? e($r['admin_name']) : '<span class="muted">deleted admin</span>' ?></td>
      <td><span class="type-badge"><?= e($labels[$r['action']] ?? $r['action']) ?></span></td>
      <td><?= e($r['target_label']) ?></td>
      <td class="muted small"><?= e($r['details']) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div></div>
<?php require APP_PATH . '/views/partials/pager.php'; ?>
<?php endif; ?>
