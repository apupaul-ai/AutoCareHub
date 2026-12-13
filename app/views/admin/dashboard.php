<?php $pageScripts = ['vendor/chart.umd.min.js', 'api.js', 'admin.js']; ?>
<div id="admin-dash">
  <div id="admin-error" class="alert alert-error load-error" role="alert" hidden>
    <span id="admin-error-text">Could not load the statistics.</span>
    <button type="button" class="btn btn-light btn-sm" id="admin-retry">Try again</button>
  </div>

  <div class="stat-grid-4">
    <div class="stat-card"><span class="stat-icon ic-blue"><?= icon('users', 22) ?></span><span class="stat-label">Registered users</span><span class="stat-num" data-stat="users">…</span><span class="stat-sub" data-stat="users-sub"></span></div>
    <div class="stat-card"><span class="stat-icon ic-teal"><?= icon('car', 22) ?></span><span class="stat-label">Vehicles</span><span class="stat-num" data-stat="vehicles">…</span></div>
    <div class="stat-card"><span class="stat-icon ic-amber"><?= icon('wrench', 22) ?></span><span class="stat-label">Service records</span><span class="stat-num" data-stat="services">…</span></div>
    <div class="stat-card"><span class="stat-icon ic-violet"><?= icon('chart', 22) ?></span><span class="stat-label">Total recorded expenses</span><span class="stat-num" data-stat="total_expense">…</span></div>
  </div>

  <div class="grid-2 dash-grid">
    <div class="card">
      <h2>New registrations <span class="hint">last 6 months</span></h2>
      <div class="chart-box"><canvas id="signup-chart" aria-label="New users per month" role="img"></canvas></div>
    </div>
    <div class="card">
      <h2>Vehicle types</h2>
      <ul class="plain-list" id="type-list"><li class="muted">Loading…</li></ul>
      <p class="muted small" id="overdue-note"></p>
    </div>
  </div>

  <div class="card card-flush">
    <div class="section-head"><h2>Newest users</h2><a href="<?= e(url('/admin/users')) ?>">View all users</a></div>
    <div class="table-wrap"><table>
      <thead><tr><th>Name</th><th>Email</th><th>Status</th><th>Joined</th></tr></thead>
      <tbody id="recent-users"><tr><td colspan="4" class="muted">Loading…</td></tr></tbody>
    </table></div>
  </div>
</div>
