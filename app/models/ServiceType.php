<?php
class ServiceType extends Model
{
    public function all(): array
    {
        return $this->db->query('SELECT id, name, for_reminder FROM service_types ORDER BY id')->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT id, name, for_reminder FROM service_types WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** Only the categories allowed for maintenance reminders. */
    public function forReminders(): array
    {
        return $this->db->query('SELECT id, name FROM service_types WHERE for_reminder = 1 ORDER BY id')->fetchAll();
    }

    /** Every type with how many service records and reminders use it. */
    public function allWithUsage(): array
    {
        return $this->db->query(
            'SELECT t.id, t.name, t.for_reminder,
                    (SELECT COUNT(*) FROM service_records s WHERE s.service_type_id = t.id)       AS service_count,
                    (SELECT COUNT(*) FROM maintenance_reminders r WHERE r.service_type_id = t.id) AS reminder_count
             FROM service_types t ORDER BY t.id'
        )->fetchAll();
    }

    /** Throws PDOException (code 1062) when the name already exists. */
    public function create(string $name, bool $forReminder): int
    {
        $stmt = $this->db->prepare('INSERT INTO service_types (name, for_reminder) VALUES (?, ?)');
        $stmt->execute([$name, $forReminder ? 1 : 0]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, string $name, bool $forReminder): void
    {
        $stmt = $this->db->prepare('UPDATE service_types SET name = ?, for_reminder = ? WHERE id = ?');
        $stmt->execute([$name, $forReminder ? 1 : 0, $id]);
    }

    public function usageCount(int $id): int
    {
        $stmt = $this->db->prepare(
            'SELECT (SELECT COUNT(*) FROM service_records WHERE service_type_id = ?) + (SELECT COUNT(*) FROM maintenance_reminders WHERE service_type_id = ?)'
        );
        $stmt->execute([$id, $id]);
        return (int) $stmt->fetchColumn();
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM service_types WHERE id = ?');
        $stmt->execute([$id]);
    }
}
