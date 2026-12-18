<?php
declare(strict_types=1);

namespace SIS\Models;

final class UserRepository extends Repository
{
    public function findByEmail(string $email): ?array
    {
        return $this->row('SELECT * FROM users WHERE email=? AND status="Active" LIMIT 1', [$email]);
    }

    public function find(int $id): ?array
    {
        return $this->row('SELECT id,name,email,role,status,created_at FROM users WHERE id=?', [$id]);
    }

    public function emailTaken(string $email, int $exceptUserId = 0): bool
    {
        return $this->value('SELECT id FROM users WHERE email=? AND id<>?', [$email, $exceptUserId]) !== null;
    }

    public function create(string $name, string $email, string $hash, string $role, string $status = 'Active'): int
    {
        $this->run('INSERT INTO users(name,email,password_hash,role,status) VALUES(?,?,?,?,?)', [$name, $email, $hash, $role, $status]);
        return $this->lastId();
    }

    public function updateIdentity(int $id, string $name, string $email): void
    {
        $this->run('UPDATE users SET name=?,email=? WHERE id=?', [$name, $email, $id]);
    }

    public function passwordHash(int $id): ?string
    {
        return $this->value('SELECT password_hash FROM users WHERE id=?', [$id]);
    }

    public function updatePassword(int $id, string $hash): void
    {
        $this->run('UPDATE users SET password_hash=? WHERE id=?', [$hash, $id]);
    }

    /** Profile page data: account plus the student/teacher profile and department. */
    public function profile(int $id): ?array
    {
        return $this->row(
            'SELECT u.name,u.email,u.role,u.created_at,s.student_number,s.year_level,s.phone student_phone,t.teacher_number,t.specialty,t.phone teacher_phone,
                    d.name department
             FROM users u
             LEFT JOIN students s ON s.user_id=u.id
             LEFT JOIN teachers t ON t.user_id=u.id
             LEFT JOIN departments d ON d.id=COALESCE(s.department_id,t.department_id)
             WHERE u.id=?',
            [$id]
        );
    }

    // ---- password reset tokens (FR-A9) ----

    public function createResetToken(int $userId, string $tokenHash, int $minutes): void
    {
        $this->run('UPDATE password_resets SET used=1 WHERE user_id=?', [$userId]);
        $this->run(
            'INSERT INTO password_resets(user_id,token_hash,expires_at) VALUES(?,?,DATE_ADD(NOW(),INTERVAL ? MINUTE))',
            [$userId, $tokenHash, $minutes]
        );
    }

    public function findValidResetToken(string $tokenHash): ?array
    {
        return $this->row('SELECT id,user_id FROM password_resets WHERE token_hash=? AND used=0 AND expires_at>NOW()', [$tokenHash]);
    }

    public function consumeResetToken(int $id): void
    {
        $this->run('UPDATE password_resets SET used=1 WHERE id=?', [$id]);
    }
}
