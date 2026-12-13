<?php $query = ['q' => $q]; ?>
<div class="page-head">
  <form method="get" action="<?= e(url('/admin/vehicles')) ?>" class="filter-bar" role="search">
    <label for="q" class="sr-only">Search</label>
    <input type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Brand, model, registration or owner email" maxlength="100" class="search-input">
    <button type="submit" class="btn btn-light"><?= icon('search', 16) ?> Search</button>
    <?php if ($q !== ''): ?><a class="btn btn-light" href="<?= e(url('/admin/vehicles')) ?>">Clear</a><?php endif; ?>
  </form>
</div>
<p class="muted"><?= (int) $total ?> vehicle<?= $total === 1 ? '' : 's' ?> in the system</p>
<?php if (!$rows): ?>
  <div class="card empty-state"><h2>No vehicles found</h2></div>
<?php else: ?>
<div class="card card-flush"><div class="table-wrap"><table>
  <thead><tr><th>Vehicle</th><th>Registration</th><th>Type</th><th>Owner</th><th class="r">Mileage</th><th class="r">Services</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><strong><?= e($r['brand'] . ' ' . $r['model']) ?></strong><div class="muted small"><?= e($r['manufacturing_year']) ?></div></td>
      <td><span class="plate"><?= e($r['registration_number']) ?></span></td>
      <td><?= e($r['vehicle_type']) ?></td>
      <td><a class="row-title" href="<?= e(url('/admin/users/' . $r['owner_id'])) ?>"><?= e($r['owner_name']) ?></a><div class="muted small"><?= e($r['owner_email']) ?></div></td>
      <td class="r nowrap"><?= e(number_format((int) $r['current_mileage'])) ?> km</td>
      <td class="r"><?= e($r['service_count']) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div></div>
<?php require APP_PATH . '/views/partials/pager.php'; ?>
<?php endif; ?>
