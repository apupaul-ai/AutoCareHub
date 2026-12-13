<?php $name = $old['name'] ?? $type['name']; $forReminder = array_key_exists('for_reminder', $old) ? $old['for_reminder'] : (bool) $type['for_reminder']; ?>
<a class="back-link" href="<?= e(url('/admin/service-types')) ?>">‹ All service types</a>
<div class="card form-card">
  <form method="post" action="<?= e(url('/admin/service-types/' . $type['id'] . '/update')) ?>" novalidate>
    <?= Csrf::field() ?>
    <label for="name">Name
      <input type="text" id="name" name="name" value="<?= e($name) ?>" maxlength="60" required autofocus<?= isset($errors['name']) ? ' class="invalid" aria-invalid="true"' : '' ?>>
      <?php if (isset($errors['name'])): ?><span class="field-error"><?= e($errors['name']) ?></span><?php endif; ?>
    </label>
    <label class="check-label"><input type="checkbox" name="for_reminder" value="1" <?= $forReminder ? 'checked' : '' ?>> Can be used as a reminder category</label>
    <div class="form-actions">
      <button type="submit" class="btn btn-primary">Save changes</button>
      <a class="btn btn-light" href="<?= e(url('/admin/service-types')) ?>">Cancel</a>
    </div>
  </form>
</div>
