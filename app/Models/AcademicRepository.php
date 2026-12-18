<?php
declare(strict_types=1);

namespace SIS\Models;

/** Grades, attendance and the report queries built on them. */
final class AcademicRepository extends Repository
{
    // ---------------------------------------------------------------- grades

    /** Approved students of a course with their marks (null marks when not graded yet). */
    public function roster(int $courseId, string $search = ''): array
    {
        $sql = 'SELECT e.id enrollment_id,s.student_number,u.name student,u.email,g.id grade_id,g.midterm,g.coursework,g.final_exam,g.score,g.grade
                FROM enrollments e JOIN students s ON s.id=e.student_id JOIN users u ON u.id=s.user_id
                LEFT JOIN grades g ON g.enrollment_id=e.id WHERE e.course_id=? AND e.status="Approved"';
        $params = [$courseId];
        if ($search !== '') {
            $sql .= ' AND u.name LIKE ?';
            $params[] = '%' . $search . '%';
        }
        return $this->rows($sql . ' ORDER BY u.name', $params);
    }

    public function enrollmentCourse(int $enrollmentId): ?int
    {
        $v = $this->value('SELECT course_id FROM enrollments WHERE id=? AND status="Approved"', [$enrollmentId]);
        return $v === null ? null : (int)$v;
    }

    public function saveMarks(int $enrollmentId, float $midterm, float $coursework, float $final, float $total, string $letter): void
    {
        $this->run(
            'INSERT INTO grades(enrollment_id,midterm,coursework,final_exam,score,grade) VALUES(?,?,?,?,?,?)
             ON DUPLICATE KEY UPDATE midterm=VALUES(midterm),coursework=VALUES(coursework),final_exam=VALUES(final_exam),score=VALUES(score),grade=VALUES(grade)',
            [$enrollmentId, $midterm, $coursework, $final, $total, $letter]
        );
    }

    public function gradeCourse(int $gradeId): ?int
    {
        $v = $this->value('SELECT e.course_id FROM grades g JOIN enrollments e ON e.id=g.enrollment_id WHERE g.id=?', [$gradeId]);
        return $v === null ? null : (int)$v;
    }

    public function deleteGrade(int $gradeId): void
    {
        $this->run('DELETE FROM grades WHERE id=?', [$gradeId]);
    }

    /** One row per approved course of a student, graded or not. */
    public function studentGrades(int $studentId): array
    {
        return $this->rows(
            'SELECT c.course_code,c.title,c.credits,c.semester,g.midterm,g.coursework,g.final_exam,g.score,g.grade
             FROM enrollments e JOIN courses c ON c.id=e.course_id LEFT JOIN grades g ON g.enrollment_id=e.id
             WHERE e.student_id=? AND e.status="Approved" ORDER BY c.course_code',
            [$studentId]
        );
    }

    public function pendingGradesForTeacher(int $teacherId): int
    {
        return (int)$this->value(
            'SELECT COUNT(*) FROM enrollments e JOIN courses c ON c.id=e.course_id LEFT JOIN grades g ON g.enrollment_id=e.id
             WHERE c.teacher_id=? AND e.status="Approved" AND g.score IS NULL',
            [$teacherId]
        );
    }

    // ------------------------------------------------------------ attendance

    /** enrollment_id => status for one lecture. */
    public function statusesOn(int $courseId, string $date): array
    {
        $map = [];
        foreach ($this->rows(
            'SELECT a.enrollment_id,a.status FROM attendance a JOIN enrollments e ON e.id=a.enrollment_id WHERE e.course_id=? AND a.attendance_date=?',
            [$courseId, $date]
        ) as $r) {
            $map[(int)$r['enrollment_id']] = $r['status'];
        }
        return $map;
    }

    public function saveAttendance(int $enrollmentId, string $date, string $status): void
    {
        $this->run(
            'INSERT INTO attendance(enrollment_id,attendance_date,status) VALUES(?,?,?) ON DUPLICATE KEY UPDATE status=VALUES(status)',
            [$enrollmentId, $date, $status]
        );
    }

    /** Lecture dates already recorded for a course, newest first, with a present/late/absent tally. */
    public function lectureHistory(int $courseId, int $limit = 15): array
    {
        return $this->rows(
            'SELECT a.attendance_date,SUM(a.status="Present") present,SUM(a.status="Late") late,SUM(a.status="Absent") absent
             FROM attendance a JOIN enrollments e ON e.id=a.enrollment_id WHERE e.course_id=?
             GROUP BY a.attendance_date ORDER BY a.attendance_date DESC LIMIT ' . $limit,
            [$courseId]
        );
    }

    public function deleteLecture(int $courseId, string $date): int
    {
        return $this->run(
            'DELETE a FROM attendance a JOIN enrollments e ON e.id=a.enrollment_id WHERE e.course_id=? AND a.attendance_date=?',
            [$courseId, $date]
        );
    }

    /** Per-course attendance tally of one student. */
    public function studentAttendance(int $studentId): array
    {
        return $this->rows(
            'SELECT c.course_code,c.title,SUM(a.status="Present") present,SUM(a.status="Late") late,SUM(a.status="Absent") absent
             FROM enrollments e JOIN courses c ON c.id=e.course_id LEFT JOIN attendance a ON a.enrollment_id=e.id
             WHERE e.student_id=? AND e.status="Approved" GROUP BY e.id,c.course_code,c.title ORDER BY c.course_code',
            [$studentId]
        );
    }

    /** Overall attendance of the students in a teacher's courses (null when nothing recorded). */
    public function teacherAttendance(int $teacherId): ?float
    {
        $r = $this->row(
            'SELECT COALESCE(SUM(a.status="Present"),0) p,COALESCE(SUM(a.status="Late"),0) l,COALESCE(SUM(a.status="Absent"),0) a
             FROM attendance a JOIN enrollments e ON e.id=a.enrollment_id JOIN courses c ON c.id=e.course_id WHERE c.teacher_id=?',
            [$teacherId]
        );
        return \SIS\Services\Grading::attendancePercent((int)$r['p'], (int)$r['l'], (int)$r['a']);
    }

    // --------------------------------------------------------------- reports

    public function studentsByDepartment(): array
    {
        return $this->rows(
            'SELECT COALESCE(d.name,"Unassigned") department,COUNT(s.id) total FROM students s LEFT JOIN departments d ON d.id=s.department_id GROUP BY d.id,d.name ORDER BY total DESC,department'
        );
    }

    public function enrollmentSummary(): array
    {
        return $this->rows(
            'SELECT c.course_code,c.title,c.capacity,COALESCE(SUM(e.status="Approved"),0) approved,COALESCE(SUM(e.status="Pending"),0) pending,COALESCE(SUM(e.status="Rejected"),0) rejected
             FROM courses c LEFT JOIN enrollments e ON e.course_id=c.id GROUP BY c.id,c.course_code,c.title,c.capacity ORDER BY c.course_code'
        );
    }

    public function academicSummary(): array
    {
        return $this->rows(
            'SELECT c.course_code,c.title,COUNT(g.id) graded,ROUND(AVG(g.score),1) avg_score,
                    COALESCE(SUM(g.grade<>"F"),0) passed,COALESCE(SUM(g.grade="F"),0) failed
             FROM courses c LEFT JOIN enrollments e ON e.course_id=c.id AND e.status="Approved" LEFT JOIN grades g ON g.enrollment_id=e.id
             GROUP BY c.id,c.course_code,c.title ORDER BY c.course_code'
        );
    }

    public function studentsExport(): array
    {
        return $this->rows(
            'SELECT s.student_number,u.name,u.email,COALESCE(d.name,"") department,COALESCE(s.year_level,"") year_level,u.status
             FROM students s JOIN users u ON u.id=s.user_id LEFT JOIN departments d ON d.id=s.department_id ORDER BY u.name'
        );
    }

    public function enrollmentsExport(): array
    {
        return $this->rows(
            'SELECT s.student_number,u.name student,c.course_code,c.title,c.credits,e.status,e.requested_at
             FROM enrollments e JOIN students s ON s.id=e.student_id JOIN users u ON u.id=s.user_id JOIN courses c ON c.id=e.course_id
             ORDER BY u.name,c.course_code'
        );
    }

    public function academicExport(): array
    {
        return $this->rows(
            'SELECT s.student_number,u.name student,c.course_code,c.title,c.credits,g.midterm,g.coursework,g.final_exam,g.score,g.grade,
                    COUNT(a.id) lectures,COALESCE(SUM(a.status="Present"),0) present,COALESCE(SUM(a.status="Late"),0) late,COALESCE(SUM(a.status="Absent"),0) absent
             FROM enrollments e JOIN students s ON s.id=e.student_id JOIN users u ON u.id=s.user_id JOIN courses c ON c.id=e.course_id
             LEFT JOIN grades g ON g.enrollment_id=e.id LEFT JOIN attendance a ON a.enrollment_id=e.id
             WHERE e.status="Approved"
             GROUP BY e.id,s.student_number,u.name,c.course_code,c.title,c.credits,g.midterm,g.coursework,g.final_exam,g.score,g.grade
             ORDER BY u.name,c.course_code'
        );
    }
}
