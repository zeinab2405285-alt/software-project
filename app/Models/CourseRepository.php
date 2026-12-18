<?php
declare(strict_types=1);

namespace SIS\Models;

final class CourseRepository extends Repository
{
    private const BASE = 'SELECT c.*,d.name department,u.name teacher,p.course_code prereq_code,p.title prereq_title,
                (SELECT COUNT(*) FROM enrollments x WHERE x.course_id=c.id AND x.status="Approved") enrolled
            FROM courses c
            LEFT JOIN departments d ON d.id=c.department_id
            LEFT JOIN teachers t ON t.id=c.teacher_id
            LEFT JOIN users u ON u.id=t.user_id
            LEFT JOIN courses p ON p.id=c.prerequisite_id';

    /** Filters: q (code, title or instructor), department_id, status. Optional teacher scope. */
    public function search(array $f = [], ?int $teacherId = null): array
    {
        [$where, $params] = $this->where($f, $teacherId);
        return $this->rows(self::BASE . $where . ' ORDER BY c.course_code', $params);
    }

    /** Catalog for a student: same as search plus the student's own request status per course. */
    public function catalogForStudent(int $studentId, array $f = []): array
    {
        $f['status'] = 'Active';
        [$where, $params] = $this->where($f, null);
        $sql = str_replace(
            'FROM courses c',
            'FROM courses c LEFT JOIN enrollments me ON me.course_id=c.id AND me.student_id=?',
            self::BASE
        );
        $sql = str_replace('SELECT c.*,', 'SELECT c.*,me.status my_status,me.id my_enrollment_id,', $sql);
        return $this->rows($sql . $where . ' ORDER BY c.course_code', array_merge([$studentId], $params));
    }

    private function where(array $f, ?int $teacherId): array
    {
        $sql = ' WHERE 1=1';
        $params = [];
        if (($f['q'] ?? '') !== '') {
            $sql .= ' AND (c.course_code LIKE ? OR c.title LIKE ? OR u.name LIKE ?)';
            $like = '%' . $f['q'] . '%';
            array_push($params, $like, $like, $like);
        }
        if (($f['department_id'] ?? '') !== '') {
            $sql .= ' AND c.department_id=?';
            $params[] = (int)$f['department_id'];
        }
        if (in_array($f['status'] ?? '', ['Active', 'Inactive'], true)) {
            $sql .= ' AND c.status=?';
            $params[] = $f['status'];
        }
        if ($teacherId !== null) {
            $sql .= ' AND c.teacher_id=?';
            $params[] = $teacherId;
        }
        return [$sql, $params];
    }

    public function find(int $id): ?array
    {
        return $this->row(self::BASE . ' WHERE c.id=?', [$id]);
    }

    /** Short list for drop-downs (prerequisite, manual enrollment, announcement target). */
    public function options(?int $teacherId = null, bool $activeOnly = false): array
    {
        $sql = 'SELECT id,course_code,title,credits FROM courses WHERE 1=1';
        $params = [];
        if ($teacherId !== null) {
            $sql .= ' AND teacher_id=?';
            $params[] = $teacherId;
        }
        if ($activeOnly) {
            $sql .= ' AND status="Active"';
        }
        return $this->rows($sql . ' ORDER BY course_code', $params);
    }

    public function summary(): array
    {
        return $this->row(
            'SELECT COUNT(*) total,COALESCE(SUM(status="Active"),0) active,COUNT(DISTINCT department_id) departments,COALESCE(SUM(credits),0) credits FROM courses'
        ) ?? ['total' => 0, 'active' => 0, 'departments' => 0, 'credits' => 0];
    }

    public function save(?int $id, array $v): void
    {
        $params = [$v['course_code'], $v['title'], $v['department_id'], $v['teacher_id'], $v['credits'], $v['capacity'],
            $v['semester'], $v['prerequisite_id'], $v['class_day'], $v['class_time'], $v['status']];
        if ($id) {
            $this->run(
                'UPDATE courses SET course_code=?,title=?,department_id=?,teacher_id=?,credits=?,capacity=?,semester=?,prerequisite_id=?,class_day=?,class_time=?,status=? WHERE id=?',
                array_merge($params, [$id])
            );
        } else {
            $this->run(
                'INSERT INTO courses(course_code,title,department_id,teacher_id,credits,capacity,semester,prerequisite_id,class_day,class_time,status) VALUES(?,?,?,?,?,?,?,?,?,?,?)',
                $params
            );
        }
    }

    public function delete(int $id): void
    {
        $this->run('DELETE FROM courses WHERE id=?', [$id]);
    }

    public function teacherOf(int $courseId): ?int
    {
        $v = $this->value('SELECT teacher_id FROM courses WHERE id=?', [$courseId]);
        return $v === null ? null : (int)$v;
    }

    public function exists(int $courseId): bool
    {
        return $this->value('SELECT id FROM courses WHERE id=?', [$courseId]) !== null;
    }

    public function scheduledOn(int $teacherId, string $day): array
    {
        return $this->rows(
            'SELECT course_code,title,class_time FROM courses WHERE teacher_id=? AND class_day=? AND status="Active" ORDER BY class_time',
            [$teacherId, $day]
        );
    }

    public function count(): int
    {
        return (int)$this->value('SELECT COUNT(*) FROM courses');
    }
}
