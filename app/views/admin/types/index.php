<div class="grid-2 types-grid">
  <div class="card card-flush">
    <div class="section-head"><h2>Service types</h2></div>
    <div class="table-wrap"><table>
      <thead><tr><th>Name</th><th>Reminder category</th><th class="r">Services</th><th class="r">Reminders</th><th class="r">Actions</th></tr></thead>
      <tbody>
      <?php foreach ($types as $t): $used = (int) $t['service_count'] + (int) $t['reminder_count']; ?>
        <tr>
          <td><span class="type-badge"><?= e($t['name']) ?></span></td>
          <td><?= $t['for_reminder'] ? 'Yes' : '<span class="muted">No</span>' ?></td>
          <td class="r"><?= e($t['service_count']) ?></td>
          <td class="r"><?= e($t['reminder_count']) ?></td>
          <td class="r nowrap">
            <a class="btn btn-light btn-sm" href="<?= e(url('/admin/service-types/' . $t['id'] . '/edit')) ?>"><?= icon('edit', 16) ?> Edit</a>
            <?php if ($used === 0): ?>
              <form method="post" action="<?= e(url('/admin/service-types/' . $t['id'] . '/delete')) ?>" class="inline-form" data-confirm="Delete the service type &quot;<?= e($t['name']) ?>&quot;?">
                <?= Csrf::field() ?><button type="submit" class="btn btn-danger btn-sm"><?= icon('trash', 16) ?> Delete</button>
              </form>
            <?php else: ?><span class="muted small">in use</span><?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  </div>

  <div class="card">
    <h2>Add a service type</h2>
    <form method="post" action="<?= e(url('/admin/service-types')) ?>" novalidate>
      <?= Csrf::field() ?>
      <label for="name">Name
        <input type="text" id="name" name="name" value="<?= e($old['name'] ?? '') ?>" maxlength="60" required<?= isset($errors['name']) ? ' class="invalid" aria-invalid="true"' : '' ?>>
        <?php if (isset($errors['name'])): ?><span class="field-error"><?= e($errors['name']) ?></span><?php endif; ?>
      </label>
      <label class="check-label"><input type="checkbox" name="for_reminder" value="1" <?= !empty($old['for_reminder']) || !$old ? 'checked' : '' ?>> Can be used as a reminder category</label>
      <button type="submit" class="btn btn-primary">Add service type</button>
    </form>
    <p class="muted small">These names fill the dropdowns on the service record and reminder forms. A type that is already used cannot be deleted.</p>
  </div>
</div>
