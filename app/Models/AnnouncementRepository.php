<?php
declare(strict_types=1);

namespace SIS\Models;

final class AnnouncementRepository extends Repository
{
    private const BASE = 'SELECT a.*,u.name creator,c.course_code FROM announcements a
                          LEFT JOIN users u ON u.id=a.created_by LEFT JOIN courses c ON c.id=a.course_id';

    /** Announcements a user may read: admins see everything, others only published ones for their audience. */
    public function visibleTo(string $role, int $userId, int $studentId = 0, int $limit = 0): array
    {
        $sql = self::BASE;
        $params = [];
        if ($role === 'student') {
            $sql .= ' WHERE a.status="Published" AND a.audience IN ("All","Students")
                      AND (a.course_id IS NULL OR a.course_id IN (SELECT course_id FROM enrollments WHERE student_id=? AND status="Approved"))';
            $params[] = $studentId;
        } elseif ($role === 'teacher') {
            $sql .= ' WHERE (a.status="Published" AND a.audience IN ("All","Teachers") AND a.course_id IS NULL) OR a.created_by=?';
            $params[] = $userId;
        }
        $sql .= ' ORDER BY a.created_at DESC,a.id DESC' . ($limit > 0 ? ' LIMIT ' . $limit : '');
        return $this->rows($sql, $params);
    }

    public function creator(int $id): ?int
    {
        $v = $this->value('SELECT created_by FROM announcements WHERE id=?', [$id]);
        return $v === null ? null : (int)$v;
    }

    public function exists(int $id): bool
    {
        return $this->value('SELECT id FROM announcements WHERE id=?', [$id]) !== null;
    }

    public function save(?int $id, array $v): void
    {
        if ($id) {
            $this->run(
                'UPDATE announcements SET title=?,body=?,audience=?,course_id=?,status=? WHERE id=?',
                [$v['title'], $v['body'], $v['audience'], $v['course_id'], $v['status'], $id]
            );
        } else {
            $this->run(
                'INSERT INTO announcements(title,body,audience,course_id,status,created_by) VALUES(?,?,?,?,?,?)',
                [$v['title'], $v['body'], $v['audience'], $v['course_id'], $v['status'], $v['created_by']]
            );
        }
    }

    public function delete(int $id): void
    {
        $this->run('DELETE FROM announcements WHERE id=?', [$id]);
    }
}
