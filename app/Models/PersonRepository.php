<?php
declare(strict_types=1);

namespace SIS\Models;

use PDO;
use RuntimeException;

/** Students and teachers share one repository: a user account plus a profile row. */
final class PersonRepository extends Repository
{
    private string $table;
    private string $prefix;
    private string $role;

    public function __construct(PDO $db, string $kind)
    {
        parent::__construct($db);
        if ($kind === 'teacher') {
            [$this->table, $this->prefix, $this->role] = ['teachers', 'TCH-', 'teacher'];
        } else {
            [$this->table, $this->prefix, $this->role] = ['students', 'STU-', 'student'];
        }
    }

    public function role(): string
    {
        return $this->role;
    }

    /** Filters: q (name, e-mail or number), status, department_id. */
    public function search(array $f = [], int $limit = 0): array
    {
        $number = $this->role === 'student' ? 'student_number' : 'teacher_number';
        $sql = "SELECT p.*,p.$number AS number,u.name,u.email,u.status,u.created_at,d.name department
                FROM {$this->table} p JOIN users u ON u.id=p.user_id LEFT JOIN departments d ON d.id=p.department_id WHERE 1=1";
        $params = [];
        if (($f['q'] ?? '') !== '') {
            $sql .= " AND (u.name LIKE ? OR u.email LIKE ? OR p.$number LIKE ?)";
            $like = '%' . $f['q'] . '%';
            array_push($params, $like, $like, $like);
        }
        if (in_array($f['status'] ?? '', ['Active', 'Inactive'], true)) {
            $sql .= ' AND u.status=?';
            $params[] = $f['status'];
        }
        if (($f['department_id'] ?? '') !== '') {
            $sql .= ' AND p.department_id=?';
            $params[] = (int)$f['department_id'];
        }
        $sql .= $limit > 0 ? ' ORDER BY u.created_at DESC,p.id DESC LIMIT ' . $limit : ' ORDER BY u.name';
        return $this->rows($sql, $params);
    }

    public function find(int $id): ?array
    {
        return $this->row(
            "SELECT p.*,u.name,u.email,u.status FROM {$this->table} p JOIN users u ON u.id=p.user_id WHERE p.id=?",
            [$id]
        );
    }

    public function userIdOf(int $id): ?int
    {
        $v = $this->value("SELECT user_id FROM {$this->table} WHERE id=?", [$id]);
        return $v === null ? null : (int)$v;
    }

    public function profileIdForUser(int $userId): int
    {
        return (int)$this->value("SELECT id FROM {$this->table} WHERE user_id=?", [$userId]);
    }

    public function count(): int
    {
        return (int)$this->value("SELECT COUNT(*) FROM {$this->table}");
    }

    /** Creates the account and profile atomically. Fields: name,email,hash,status,department_id,year_level,specialty,phone. */
    public function create(array $v): int
    {
        $users = new UserRepository($this->db);
        $this->db->beginTransaction();
        try {
            $uid = $users->create($v['name'], $v['email'], $v['hash'], $this->role, $v['status']);
            $this->insertProfile($uid, $v);
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
        return $uid;
    }

    /** Profile row only (used by public registration, which already created the user). */
    public function insertProfile(int $userId, array $v = []): void
    {
        $dept = $v['department_id'] ?? null;
        if ($this->role === 'student') {
            $this->run(
                'INSERT INTO students(user_id,student_number,department_id,year_level,phone) VALUES(?,?,?,?,?)',
                [$userId, $this->prefix . $userId, $dept, $v['year_level'] ?? null, $v['phone'] ?? '']
            );
        } else {
            $this->run(
                'INSERT INTO teachers(user_id,teacher_number,department_id,specialty,phone) VALUES(?,?,?,?,?)',
                [$userId, $this->prefix . $userId, $dept, $v['specialty'] ?? '', $v['phone'] ?? '']
            );
        }
    }

    public function update(int $id, array $v): void
    {
        $userId = $this->userIdOf($id);
        if ($userId === null) {
            throw new RuntimeException('Record not found.');
        }
        $this->run('UPDATE users SET name=?,email=?,status=? WHERE id=?', [$v['name'], $v['email'], $v['status'], $userId]);
        if ($this->role === 'student') {
            $this->run('UPDATE students SET department_id=?,year_level=?,phone=? WHERE id=?', [$v['department_id'], $v['year_level'], $v['phone'], $id]);
        } else {
            $this->run('UPDATE teachers SET department_id=?,specialty=?,phone=? WHERE id=?', [$v['department_id'], $v['specialty'], $v['phone'], $id]);
        }
    }

    public function updatePhone(int $userId, string $phone): void
    {
        $this->run("UPDATE {$this->table} SET phone=? WHERE user_id=?", [$phone, $userId]);
    }

    public function delete(int $id): void
    {
        $userId = $this->userIdOf($id);
        if ($userId === null) {
            throw new RuntimeException('Record not found.');
        }
        $this->run('DELETE FROM users WHERE id=?', [$userId]);
    }
}
