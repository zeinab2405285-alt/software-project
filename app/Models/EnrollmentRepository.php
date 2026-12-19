<?php
declare(strict_types=1);

namespace SIS\Models;

final class EnrollmentRepository extends Repository
{
    public function find(int $id): ?array
    {
        return $this->row(
            'SELECT e.*,c.course_code,c.title,c.teacher_id,s.user_id student_user_id FROM enrollments e
             JOIN courses c ON c.id=e.course_id JOIN students s ON s.id=e.student_id WHERE e.id=?',
            [$id]
        );
    }

    public function findFor(int $studentId, int $courseId): ?array
    {
        return $this->row('SELECT * FROM enrollments WHERE student_id=? AND course_id=?', [$studentId, $courseId]);
    }

    /** Credit hours already committed by approved and pending requests (BR-1). */
    public function creditsUsed(int $studentId): int
    {
        return (int)$this->value(
            'SELECT COALESCE(SUM(c.credits),0) FROM enrollments e JOIN courses c ON c.id=e.course_id WHERE e.student_id=? AND e.status IN ("Approved","Pending")',
            [$studentId]
        );
    }

    public function approvedCount(int $courseId): int
    {
        return (int)$this->value('SELECT COUNT(*) FROM enrollments WHERE course_id=? AND status="Approved"', [$courseId]);
    }

    public function hasApproved(int $studentId, int $courseId): bool
    {
        return $this->value('SELECT id FROM enrollments WHERE student_id=? AND course_id=? AND status="Approved"', [$studentId, $courseId]) !== null;
    }

    /** New request, or a fresh request after a rejection (FR-S8). */
    public function request(int $studentId, int $courseId, string $status = 'Pending'): void
    {
        $this->run(
            'INSERT INTO enrollments(student_id,course_id,status) VALUES(?,?,?)
             ON DUPLICATE KEY UPDATE status=VALUES(status),requested_at=CURRENT_TIMESTAMP',
            [$studentId, $courseId, $status]
        );
    }

    /** Only the owner's Pending request can be cancelled (FR-S8). */
    public function cancelPending(int $id, int $studentId): bool
    {
        return $this->run('DELETE FROM enrollments WHERE id=? AND student_id=? AND status="Pending"', [$id, $studentId]) > 0;
    }

    public function decide(int $id, string $status): bool
    {
        return $this->run('UPDATE enrollments SET status=? WHERE id=? AND status="Pending"', [$status, $id]) > 0;
    }

    public function all(string $status = ''): array
    {
        $sql = 'SELECT e.*,u.name student,s.student_number,c.course_code,c.title,c.credits FROM enrollments e
                JOIN students s ON s.id=e.student_id JOIN users u ON u.id=s.user_id JOIN courses c ON c.id=e.course_id';
        $params = [];
        if (in_array($status, ['Pending', 'Approved', 'Rejected'], true)) {
            $sql .= ' WHERE e.status=?';
            $params[] = $status;
        }
        return $this->rows($sql . ' ORDER BY FIELD(e.status,"Pending","Approved","Rejected"),e.requested_at DESC', $params);
    }

    public function forStudent(int $studentId): array
    {
        return $this->rows(
            'SELECT e.*,c.course_code,c.title,c.credits,c.semester,u.name teacher FROM enrollments e
             JOIN courses c ON c.id=e.course_id LEFT JOIN teachers t ON t.id=c.teacher_id LEFT JOIN users u ON u.id=t.user_id
             WHERE e.student_id=? ORDER BY e.requested_at DESC,e.id DESC',
            [$studentId]
        );
    }

    public function pendingCount(?int $studentId = null): int
    {
        if ($studentId !== null) {
            return (int)$this->value('SELECT COUNT(*) FROM enrollments WHERE status="Pending" AND student_id=?', [$studentId]);
        }
        return (int)$this->value('SELECT COUNT(*) FROM enrollments WHERE status="Pending"');
    }

    public function approvedCountForStudent(int $studentId): int
    {
        return (int)$this->value('SELECT COUNT(*) FROM enrollments WHERE status="Approved" AND student_id=?', [$studentId]);
    }

    public function distinctStudentsOfTeacher(int $teacherId): int
    {
        return (int)$this->value(
            'SELECT COUNT(DISTINCT e.student_id) FROM enrollments e JOIN courses c ON c.id=e.course_id WHERE c.teacher_id=? AND e.status="Approved"',
            [$teacherId]
        );
    }
}
