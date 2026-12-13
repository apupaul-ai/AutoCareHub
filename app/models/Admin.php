<?php
/** Queries for the admin portal: system-wide numbers, user management, audit log. Only admin controllers use this. */
class Admin extends Model
{
    public const PER_PAGE = 15;

    private function like(string $q): string
    {
        return '%' . str_replace(['|', '%', '_'], ['||', '|%', '|_'], $q) . '%';   // used with ESCAPE '|'
    }

    public function stats(): array
    {
        $stmt = $this->db->prepare(
            "SELECT (SELECT COUNT(*) FROM users WHERE role = 'user')                                  AS users,
                    (SELECT COUNT(*) FROM users WHERE role = 'user' AND status = 'active')            AS active_users,
                    (SELECT COUNT(*) FROM users WHERE role = 'user' AND status = 'suspended')         AS suspended_users,
                    (SELECT COUNT(*) FROM users WHERE role = 'admin')                                 AS admins,
                    (SELECT COUNT(*) FROM users WHERE role = 'user' AND created_at >= ?)             AS new_this_month,
                    (SELECT COUNT(*) FROM cars)                                                       AS vehicles,
                    (SELECT COUNT(*) FROM service_records)                                            AS services,
                    (SELECT COALESCE(SUM(cost), 0) FROM service_records)                              AS total_expense,
                    (SELECT COUNT(*) FROM maintenance_reminders WHERE is_completed = 0 AND due_date < ?) AS overdue"
        );
        $stmt->execute([date('Y-m-01 00:00:00'), date('Y-m-d')]);
        $r = $stmt->fetch();
        return array_map(fn($v) => is_numeric($v) ? $v + 0 : $v, $r);
    }

    /** New user registrations per month: ['2026-07' => 4, ...]. */
    public function signupsMonthly(string $from, string $to): array
    {
        $stmt = $this->db->prepare(
            "SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS n FROM users
             WHERE role = 'user' AND created_at >= ? AND created_at <= ? GROUP BY ym"
        );
        $stmt->execute([$from . ' 00:00:00', $to . ' 23:59:59']);
        $out = [];
        foreach ($stmt->fetchAll() as $row) {
            $out[$row['ym']] = (int) $row['n'];
        }
        return $out;
    }

    public function vehicleTypes(): array
    {
        return $this->db->query('SELECT vehicle_type, COUNT(*) AS n FROM cars GROUP BY vehicle_type ORDER BY n DESC')->fetchAll();
    }

    public function recentUsers(int $limit = 6): array
    {
        return $this->db->query("SELECT id, name, email, status, created_at FROM users WHERE role = 'user' ORDER BY id DESC LIMIT " . (int) $limit)->fetchAll();
    }

    /** Users (and admins) with filters and paging. Returns [rows, total]. */
    public function usersPage(string $role, string $status, string $q, int $page): array
    {
        $where = ['1 = 1'];
        $params = [];
        if (in_array($role, ['user', 'admin'], true))          { $where[] = 'u.role = ?';   $params[] = $role; }
        if (in_array($status, ['active', 'suspended'], true))  { $where[] = 'u.status = ?'; $params[] = $status; }
        if ($q !== '') {
            $where[] = "(u.name LIKE ? ESCAPE '|' OR u.email LIKE ? ESCAPE '|')";
            $params[] = $this->like($q);
            $params[] = $this->like($q);
        }
        $cond = implode(' AND ', $where);

        $count = $this->db->prepare("SELECT COUNT(*) FROM users u WHERE $cond");
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $offset = max(0, ($page - 1)) * self::PER_PAGE;
        $stmt = $this->db->prepare(
            "SELECT u.id, u.name, u.email, u.role, u.status, u.created_at, u.last_login_at,
                    (SELECT COUNT(*) FROM cars c WHERE c.user_id = u.id) AS vehicle_count,
                    (SELECT COUNT(*) FROM service_records s JOIN cars c ON c.id = s.car_id WHERE c.user_id = u.id) AS service_count
             FROM users u WHERE $cond ORDER BY u.id DESC LIMIT " . self::PER_PAGE . ' OFFSET ' . (int) $offset
        );
        $stmt->execute($params);
        return [$stmt->fetchAll(), $total];
    }

    /** Every vehicle in the system with its owner. Returns [rows, total]. */
    public function vehiclesPage(string $q, int $page): array
    {
        $where = '1 = 1';
        $params = [];
        if ($q !== '') {
            $where = "(c.brand LIKE ? ESCAPE '|' OR c.model LIKE ? ESCAPE '|' OR c.registration_number LIKE ? ESCAPE '|' OR u.email LIKE ? ESCAPE '|')";
            $params = array_fill(0, 4, $this->like($q));
        }
        $count = $this->db->prepare("SELECT COUNT(*) FROM cars c JOIN users u ON u.id = c.user_id WHERE $where");
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $offset = max(0, ($page - 1)) * self::PER_PAGE;
        $stmt = $this->db->prepare(
            "SELECT c.id, c.brand, c.model, c.manufacturing_year, c.registration_number, c.vehicle_type, c.current_mileage,
                    u.id AS owner_id, u.name AS owner_name, u.email AS owner_email,
                    (SELECT COUNT(*) FROM service_records s WHERE s.car_id = c.id) AS service_count
             FROM cars c JOIN users u ON u.id = c.user_id WHERE $where ORDER BY c.id DESC LIMIT " . self::PER_PAGE . ' OFFSET ' . (int) $offset
        );
        $stmt->execute($params);
        return [$stmt->fetchAll(), $total];
    }

    public function userSummary(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT (SELECT COUNT(*) FROM cars WHERE user_id = ?) AS vehicles,
                    (SELECT COUNT(*) FROM service_records s JOIN cars c ON c.id = s.car_id WHERE c.user_id = ?) AS services,
                    (SELECT COALESCE(SUM(s.cost), 0) FROM service_records s JOIN cars c ON c.id = s.car_id WHERE c.user_id = ?) AS spent,
                    (SELECT COUNT(*) FROM maintenance_reminders r JOIN cars c ON c.id = r.car_id WHERE c.user_id = ? AND r.is_completed = 0) AS open_reminders'
        );
        $stmt->execute([$userId, $userId, $userId, $userId]);
        return $stmt->fetch();
    }

    public function activeAdminCount(): int
    {
        return (int) $this->db->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND status = 'active'")->fetchColumn();
    }

    public function setStatus(int $id, string $status): void
    {
        $stmt = $this->db->prepare('UPDATE users SET status = ? WHERE id = ?');
        $stmt->execute([$status, $id]);
    }

    /** Also removes the user's vehicles, service records and reminders (ON DELETE CASCADE). */
    public function deleteUser(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM users WHERE id = ?');
        $stmt->execute([$id]);
    }

    public function createAdmin(string $name, string $email, string $hash): int
    {
        $stmt = $this->db->prepare("INSERT INTO users (name, email, password_hash, role, must_change_password) VALUES (?, ?, ?, 'admin', 1)");
        $stmt->execute([$name, $email, $hash]);
        return (int) $this->db->lastInsertId();
    }

    public function setTemporaryPassword(int $id, string $hash): void
    {
        $stmt = $this->db->prepare('UPDATE users SET password_hash = ?, must_change_password = 1 WHERE id = ?');
        $stmt->execute([$hash, $id]);
    }

    // ---------------------------------------------------------------- audit log
    public function audit(int $adminId, string $action, ?int $targetId = null, ?string $label = null, ?string $details = null): void
    {
        $stmt = $this->db->prepare('INSERT INTO admin_audit_log (admin_id, action, target_user_id, target_label, details) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$adminId, $action, $targetId, $label, $details]);
    }

    public function auditPage(int $page): array
    {
        $total = (int) $this->db->query('SELECT COUNT(*) FROM admin_audit_log')->fetchColumn();
        $offset = max(0, ($page - 1)) * self::PER_PAGE;
        $rows = $this->db->query(
            'SELECT l.*, a.name AS admin_name, a.email AS admin_email FROM admin_audit_log l
             LEFT JOIN users a ON a.id = l.admin_id ORDER BY l.id DESC LIMIT ' . self::PER_PAGE . ' OFFSET ' . (int) $offset
        )->fetchAll();
        return [$rows, $total];
    }
}
