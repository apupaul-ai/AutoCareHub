// Admin dashboard: loads GET /api/admin/stats with the Fetch API (administrators only)
(function () {
  var root = document.getElementById('admin-dash');
  if (!root) return;

  var errorBox = document.getElementById('admin-error');
  var errorText = document.getElementById('admin-error-text');
  var chart = null;

  document.getElementById('admin-retry').addEventListener('click', load);
  load();

  function stat(name) { return root.querySelector('[data-stat="' + name + '"]'); }

  function load() {
    errorBox.hidden = true;
    Api.get('/admin/stats').then(render).catch(function (err) {
      errorText.textContent = Api.message(err);
      errorBox.hidden = false;
    });
  }

  function render(data) {
    var s = data.stats;
    stat('users').textContent = s.users;
    stat('users-sub').textContent = s.active_users + ' active · ' + s.suspended_users + ' suspended · ' + s.admins + (s.admins === 1 ? ' admin' : ' admins');
    stat('vehicles').textContent = s.vehicles;
    stat('services').textContent = s.services;
    stat('total_expense').textContent = Api.money(s.total_expense);

    chart = Api.bar(document.getElementById('signup-chart'), chart, data.signups.labels, data.signups.values, 'New users', '#6d5efc');

    var list = document.getElementById('type-list');
    list.textContent = '';
    if (!data.vehicle_types.length) list.appendChild(Api.el('li', 'muted', 'No vehicles registered yet.'));
    var max = Math.max.apply(null, data.vehicle_types.map(function (t) { return t.count; }).concat([1]));
    data.vehicle_types.forEach(function (t) {
      var li = Api.el('li', 'bar-item');
      var label = Api.el('div', 'bar-label');
      label.appendChild(Api.el('span', '', t.type));
      label.appendChild(Api.el('strong', '', String(t.count)));
      var bar = Api.el('div', 'bar'); var fill = Api.el('span');
      fill.style.width = (t.count / max * 100) + '%';
      bar.appendChild(fill);
      li.appendChild(label); li.appendChild(bar);
      list.appendChild(li);
    });
    document.getElementById('overdue-note').textContent = s.overdue + (s.overdue === 1 ? ' reminder is' : ' reminders are') + ' overdue across all users.';

    var tbody = document.getElementById('recent-users');
    tbody.textContent = '';
    if (!data.recent_users.length) {
      var tr0 = Api.el('tr'); var td0 = Api.el('td', 'muted', 'No users have registered yet.'); td0.colSpan = 4; tr0.appendChild(td0); tbody.appendChild(tr0);
    }
    data.recent_users.forEach(function (u) {
      var tr = Api.el('tr');
      var tdN = Api.el('td'); var a = Api.el('a', 'row-title', u.name); a.href = Api.baseUrl + '/admin/users/' + u.id; tdN.appendChild(a); tr.appendChild(tdN);
      tr.appendChild(Api.el('td', '', u.email));
      var tdS = Api.el('td'); tdS.appendChild(Api.el('span', 'badge badge-status-' + u.status, u.status === 'active' ? 'Active' : 'Suspended')); tr.appendChild(tdS);
      tr.appendChild(Api.el('td', 'nowrap', Api.date(u.joined.substring(0, 10))));
      tbody.appendChild(tr);
    });
  }
})();
