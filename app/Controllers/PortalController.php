<?php
declare(strict_types=1);

namespace SIS\Controllers;

use PDO;
use RuntimeException;
use SIS\Models\AcademicRepository;
use SIS\Models\AnnouncementRepository;
use SIS\Models\CourseRepository;
use SIS\Models\EnrollmentRepository;
use SIS\Models\NotificationRepository;
use SIS\Models\PersonRepository;
use SIS\Models\UserRepository;
use SIS\Services\EnrollmentPolicy;
use SIS\Services\Grading;
use SIS\Services\Validator;

/**
 * Front controller of the three portals. handlePost() performs the write actions (authorised by role,
 * CSRF-protected, validated on the server); data() collects what a page view needs.
 */
final class PortalController
{
    /** POST action name => handler method. */
    private const ACTIONS = [
        'save_person' => 'savePerson', 'delete_person' => 'deletePerson',
        'save_course' => 'saveCourse', 'delete_course' => 'deleteCourse',
        'enroll' => 'enroll', 'cancel_enrollment' => 'cancelEnrollment',
        'enrollment_status' => 'enrollmentStatus', 'add_enrollment' => 'addEnrollment',
        'save_marks' => 'saveMarks', 'delete_grade' => 'deleteGrade',
        'save_attendance' => 'saveAttendance', 'delete_lecture' => 'deleteLecture',
        'save_announcement' => 'saveAnnouncement', 'delete_announcement' => 'deleteAnnouncement',
        'mark_notifications_read' => 'markNotificationsRead',
        'update_profile' => 'updateProfile', 'change_password' => 'changePassword',
    ];

    private UserRepository $users;
    private PersonRepository $students;
    private PersonRepository $teachers;
    private CourseRepository $courses;
    private EnrollmentRepository $enrollments;
    private AcademicRepository $academic;
    private AnnouncementRepository $announcements;
    private NotificationRepository $notifications;
    private EnrollmentPolicy $policy;
    private ?int $studentId = null;
    private ?int $teacherId = null;

    public function __construct(private PDO $db, private array $user)
    {
        $this->users = new UserRepository($db);
        $this->students = new PersonRepository($db, 'student');
        $this->teachers = new PersonRepository($db, 'teacher');
        $this->courses = new CourseRepository($db);
        $this->enrollments = new EnrollmentRepository($db);
        $this->academic = new AcademicRepository($db);
        $this->announcements = new AnnouncementRepository($db);
        $this->notifications = new NotificationRepository($db);
        $this->policy = new EnrollmentPolicy($this->courses, $this->enrollments);
    }

    // ======================================================================= helpers

    private function role(string ...$roles): void
    {
        if (!in_array($this->user['role'], $roles, true)) {
            throw new RuntimeException('You are not allowed to perform this action.');
        }
    }

    private function studentId(): int
    {
        return $this->studentId ??= $this->students->profileIdForUser((int)$this->user['id']);
    }

    private function teacherId(): int
    {
        return $this->teacherId ??= $this->teachers->profileIdForUser((int)$this->user['id']);
    }

    private function post(string $key): string
    {
        return trim((string)($_POST[$key] ?? ''));
    }

    private function optionalInt(string $key): ?int
    {
        $v = $this->post($key);
        return $v === '' ? null : (int)$v;
    }

    private function filters(array $keys): array
    {
        $f = [];
        foreach ($keys as $k) {
            $f[$k] = trim((string)($_GET[$k] ?? ''));
        }
        return $f;
    }

    /** Admins manage every course, teachers only their own (server-side check, SRS NFR-S1). */
    private function assertCanManageCourse(int $courseId): void
    {
        $this->role('admin', 'teacher');
        if (!$this->courses->exists($courseId)) {
            throw new RuntimeException('Course not found.');
        }
        if ($this->user['role'] === 'teacher' && $this->courses->teacherOf($courseId) !== $this->teacherId()) {
            throw new RuntimeException('This course is not assigned to you.');
        }
    }

    private function manageableCourses(): array
    {
        return $this->user['role'] === 'teacher' ? $this->courses->options($this->teacherId()) : $this->courses->options();
    }

    /** The course chosen in ?course=, defaulting to the first available one. */
    private function selectedCourse(array $options): ?array
    {
        $wanted = (int)($_GET['course'] ?? 0);
        foreach ($options as $c) {
            if ((int)$c['id'] === $wanted) {
                return $c;
            }
        }
        return $options[0] ?? null;
    }

    private function returnTarget(): string
    {
        $to = (string)($_POST['return_to'] ?? 'dashboard');
        return preg_match('/^[a-z_]+(&[a-z_]+=[A-Za-z0-9_-]*)*$/', $to) ? $to : 'dashboard';
    }

    // ================================================================ write actions

    public function handlePost(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return;
        }
        verify_csrf();
        try {
            $method = self::ACTIONS[(string)($_POST['action'] ?? '')] ?? null;
            if ($method === null) {
                throw new RuntimeException('Unknown action.');
            }
            $this->$method();
        } catch (\PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('SIS database error: ' . $e->getMessage());
            flash('Could not save. Check duplicate values and database constraints.', 'error');
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            flash($e->getMessage(), 'error');
        }
        go('app.php?page=' . $this->returnTarget());
    }

    private function savePerson(): void
    {
        $this->role('admin');
        $repo = ($_POST['kind'] ?? '') === 'teacher' ? $this->teachers : $this->students;
        $role = $repo->role();
        $id = (int)($_POST['id'] ?? 0);
        $v = [
            'name' => $this->post('name'),
            'email' => strtolower($this->post('email')),
            'status' => $this->post('status') === 'Inactive' ? 'Inactive' : 'Active',
            'department_id' => $this->optionalInt('department_id'),
            'year_level' => $this->optionalInt('year_level'),
            'specialty' => $this->post('specialty'),
            'phone' => $this->post('phone'),
        ];
        if (!Validator::name($v['name']) || !Validator::email($v['email'])) {
            throw new RuntimeException('Enter a valid name (at least 3 characters) and email.');
        }
        if (!Validator::roleEmail($v['email'], $role)) {
            throw new RuntimeException(ucfirst($role) . ' email must end with @sis' . $role . '.edu.');
        }
        if ($v['year_level'] !== null && ($v['year_level'] < 1 || $v['year_level'] > 6)) {
            throw new RuntimeException('Academic year must be between 1 and 6.');
        }
        $ownUserId = $id ? (int)$repo->userIdOf($id) : 0;
        if ($this->users->emailTaken($v['email'], $ownUserId)) {
            throw new RuntimeException('This email is already registered.');
        }
        if ($id) {
            $repo->update($id, $v);
        } else {
            $password = (string)($_POST['password'] ?? '');
            if (!Validator::password($password)) {
                throw new RuntimeException('Initial password must contain at least ' . Validator::PASSWORD_MIN . ' characters.');
            }
            $v['hash'] = password_hash($password, PASSWORD_DEFAULT);
            $repo->create($v);
        }
        flash(ucfirst($role) . ' saved successfully.');
    }

    private function deletePerson(): void
    {
        $this->role('admin');
        $repo = ($_POST['kind'] ?? '') === 'teacher' ? $this->teachers : $this->students;
        $id = (int)($_POST['id'] ?? 0);
        if ($repo->userIdOf($id) === (int)$this->user['id']) {
            throw new RuntimeException('You cannot delete your own account.');
        }
        $repo->delete($id);
        flash('Record deleted.');
    }

    private function saveCourse(): void
    {
        $this->role('admin');
        $id = (int)($_POST['id'] ?? 0);
        $day = $this->post('class_day');
        $v = [
            'course_code' => strtoupper($this->post('course_code')),
            'title' => $this->post('title'),
            'department_id' => $this->optionalInt('department_id'),
            'teacher_id' => $this->optionalInt('teacher_id'),
            'credits' => (int)($_POST['credits'] ?? 0),
            'capacity' => (int)($_POST['capacity'] ?? 0),
            'semester' => $this->post('semester'),
            'prerequisite_id' => $this->optionalInt('prerequisite_id'),
            'class_day' => in_array($day, ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'], true) ? $day : null,
            'class_time' => mb_substr($this->post('class_time'), 0, 20) ?: null,
            'status' => $this->post('status') === 'Inactive' ? 'Inactive' : 'Active',
        ];
        if ($v['course_code'] === '' || $v['title'] === '' || $v['semester'] === '') {
            throw new RuntimeException('Course code, name and semester are required.');
        }
        if ($v['credits'] < 1 || $v['credits'] > 10 || $v['capacity'] < 1) {
            throw new RuntimeException('Credits must be 1–10 and capacity must be positive.');
        }
        if ($id && $v['prerequisite_id'] === $id) {
            throw new RuntimeException('A course cannot be its own prerequisite.');
        }
        $this->courses->save($id ?: null, $v);
        flash('Course saved.');
    }

    private function deleteCourse(): void
    {
        $this->role('admin');
        $this->courses->delete((int)($_POST['id'] ?? 0));
        flash('Course deleted.');
    }

    private function enroll(): void
    {
        $this->role('student');
        $course = $this->policy->assertCanRequest($this->studentId(), (int)($_POST['course_id'] ?? 0));
        $this->enrollments->request($this->studentId(), (int)$course['id']);
        $this->notifications->add((int)$this->user['id'], 'Your registration request for ' . $course['course_code'] . ' was sent to the administrator.');
        flash('Registration request for ' . $course['course_code'] . ' submitted. It is pending approval.');
    }

    private function cancelEnrollment(): void
    {
        $this->role('student');
        if (!$this->enrollments->cancelPending((int)($_POST['id'] ?? 0), $this->studentId())) {
            throw new RuntimeException('Only your own pending requests can be cancelled.');
        }
        flash('Request cancelled.');
    }

    private function enrollmentStatus(): void
    {
        $this->role('admin');
        $id = (int)($_POST['id'] ?? 0);
        $status = $this->post('status');
        if (!in_array($status, ['Approved', 'Rejected'], true)) {
            throw new RuntimeException('Invalid enrollment decision.');
        }
        $enrollment = $this->enrollments->find($id);
        if (!$enrollment) {
            throw new RuntimeException('Enrollment not found.');
        }
        if ($status === 'Approved') {
            $course = $this->courses->find((int)$enrollment['course_id']);
            if ($this->enrollments->approvedCount((int)$enrollment['course_id']) >= (int)$course['capacity']) {
                throw new RuntimeException('Cannot approve: course capacity has been reached.');
            }
        }
        if (!$this->enrollments->decide($id, $status)) {
            throw new RuntimeException('This request has already been decided.');
        }
        $this->notifications->add((int)$enrollment['student_user_id'], 'Your registration request for ' . $enrollment['course_code'] . ' was ' . strtolower($status) . '.');
        flash('Request ' . strtolower($status) . '.');
    }

    private function addEnrollment(): void
    {
        $this->role('admin');
        $studentId = (int)($_POST['student_id'] ?? 0);
        if (!$this->students->userIdOf($studentId)) {
            throw new RuntimeException('Choose a student.');
        }
        $course = $this->policy->assertCanRequest($studentId, (int)($_POST['course_id'] ?? 0));
        $this->enrollments->request($studentId, (int)$course['id'], 'Approved');
        $this->notifications->add((int)$this->students->userIdOf($studentId), 'You were enrolled in ' . $course['course_code'] . ' by the administrator.');
        flash('Student enrolled in ' . $course['course_code'] . '.');
    }

    private function saveMarks(): void
    {
        $courseId = (int)($_POST['course_id'] ?? 0);
        $this->assertCanManageCourse($courseId);
        $roster = $this->academic->roster($courseId);
        if (!$roster) {
            throw new RuntimeException('This course has no enrolled students yet.');
        }

        $posted = is_array($_POST['marks'] ?? null) ? $_POST['marks'] : [];
        $limits = ['midterm' => (float)Grading::MIDTERM_MAX, 'coursework' => (float)Grading::COURSEWORK_MAX, 'final_exam' => (float)Grading::FINAL_MAX];
        $parsed = [];
        $bad = [];
        foreach ($roster as $r) {
            $eid = (int)$r['enrollment_id'];
            foreach ($limits as $field => $max) {
                $raw = $posted[$eid][$field] ?? '';
                $value = Validator::mark(is_scalar($raw) ? trim((string)$raw) : '', $max);
                if ($value === null) {
                    $bad[$eid][$field] = true;
                } else {
                    $parsed[$eid][$field] = $value;
                }
            }
        }
        if ($bad) {
            $count = array_sum(array_map('count', $bad));
            $_SESSION['old_marks'] = ['course' => $courseId, 'values' => $posted, 'bad' => $bad];
            throw new RuntimeException($count . ' mark' . ($count === 1 ? '' : 's') . ' need fixing: every mark is required and must be within its maximum (Midterm 20, Coursework 30, Final 50). Nothing was saved.');
        }

        $this->db->beginTransaction();
        foreach ($parsed as $eid => $m) {
            $total = Grading::total($m['midterm'], $m['coursework'], $m['final_exam']);
            $this->academic->saveMarks($eid, $m['midterm'], $m['coursework'], $m['final_exam'], $total, Grading::letter($total));
        }
        $this->db->commit();
        flash('Grades saved for ' . count($parsed) . ' student' . (count($parsed) === 1 ? '' : 's') . '.');
    }

    private function deleteGrade(): void
    {
        $gradeId = (int)($_POST['id'] ?? 0);
        $courseId = $this->academic->gradeCourse($gradeId);
        if ($courseId === null) {
            throw new RuntimeException('Grade not found.');
        }
        $this->assertCanManageCourse($courseId);
        $this->academic->deleteGrade($gradeId);
        flash('Grade removed.');
    }

    private function saveAttendance(): void
    {
        $courseId = (int)($_POST['course_id'] ?? 0);
        $this->assertCanManageCourse($courseId);
        $date = $this->post('attendance_date');
        if ($date === '') {
            throw new RuntimeException('Choose the lecture date before saving attendance.');
        }
        if (!Validator::date($date) || $date > date('Y-m-d')) {
            throw new RuntimeException('Enter a valid lecture date (not in the future).');
        }
        $roster = $this->academic->roster($courseId);
        if (!$roster) {
            throw new RuntimeException('This course has no enrolled students yet.');
        }
        $statuses = is_array($_POST['status'] ?? null) ? $_POST['status'] : [];
        $this->db->beginTransaction();
        foreach ($roster as $r) {
            $status = (string)($statuses[$r['enrollment_id']] ?? '');
            if (!Validator::attendanceStatus($status)) {
                throw new RuntimeException('Mark every student as Present, Late or Absent.');
            }
            $this->academic->saveAttendance((int)$r['enrollment_id'], $date, $status);
        }
        $this->db->commit();
        flash('Attendance saved for ' . count($roster) . ' students on ' . $date . '.');
    }

    private function deleteLecture(): void
    {
        $courseId = (int)($_POST['course_id'] ?? 0);
        $this->assertCanManageCourse($courseId);
        $date = $this->post('attendance_date');
        if (!Validator::date($date)) {
            throw new RuntimeException('Invalid lecture date.');
        }
        $this->academic->deleteLecture($courseId, $date);
        flash('Attendance for ' . $date . ' deleted.');
    }

    private function saveAnnouncement(): void
    {
        $this->role('admin', 'teacher');
        $id = (int)($_POST['id'] ?? 0);
        $isTeacher = $this->user['role'] === 'teacher';
        $v = [
            'title' => $this->post('title'),
            'body' => $this->post('body'),
            'audience' => $this->post('audience') ?: 'All',
            'status' => $this->post('status') ?: 'Published',
            'course_id' => $this->optionalInt('course_id'),
            'created_by' => (int)$this->user['id'],
        ];
        if ($v['title'] === '' || $v['body'] === '') {
            throw new RuntimeException('Announcement title and message are required.');
        }
        if ($isTeacher) {
            $v['audience'] = 'Students';
        }
        if (!in_array($v['audience'], ['All', 'Students', 'Teachers'], true) || !in_array($v['status'], ['Draft', 'Published'], true)) {
            throw new RuntimeException('Invalid announcement settings.');
        }
        if ($v['course_id'] !== null) {
            $this->assertCanManageCourse($v['course_id']);
            $v['audience'] = 'Students';
        }
        if ($id) {
            $this->assertCanChangeAnnouncement($id);
        }
        $this->announcements->save($id ?: null, $v);
        flash('Announcement saved.');
    }

    private function deleteAnnouncement(): void
    {
        $this->role('admin', 'teacher');
        $id = (int)($_POST['id'] ?? 0);
        $this->assertCanChangeAnnouncement($id);
        $this->announcements->delete($id);
        flash('Announcement deleted.');
    }

    private function assertCanChangeAnnouncement(int $id): void
    {
        if (!$this->announcements->exists($id)) {
            throw new RuntimeException('Announcement not found.');
        }
        if ($this->user['role'] === 'teacher' && $this->announcements->creator($id) !== (int)$this->user['id']) {
            throw new RuntimeException('You can only change your own announcements.');
        }
    }

    private function markNotificationsRead(): void
    {
        $this->role('teacher', 'student');
        $this->notifications->markAllRead((int)$this->user['id']);
        flash('Notifications marked as read.');
    }

    private function updateProfile(): void
    {
        $role = $this->user['role'];
        $uid = (int)$this->user['id'];
        $name = $this->post('name');
        $email = strtolower($this->post('email'));
        if (!Validator::name($name)) {
            throw new RuntimeException('Name must contain at least ' . Validator::NAME_MIN . ' characters.');
        }
        if (!Validator::email($email)) {
            throw new RuntimeException('Enter a valid email address.');
        }
        if (!Validator::roleEmail($email, $role)) {
            throw new RuntimeException('Your email must keep the @sis' . $role . '.edu domain.');
        }
        if ($this->users->emailTaken($email, $uid)) {
            throw new RuntimeException('This email is already registered.');
        }
        $this->users->updateIdentity($uid, $name, $email);
        if ($role === 'student') {
            $this->students->updatePhone($uid, $this->post('phone'));
        } elseif ($role === 'teacher') {
            $this->teachers->updatePhone($uid, $this->post('phone'));
        }
        $_SESSION['user']['name'] = $name;
        $_SESSION['user']['email'] = $email;
        flash('Profile updated.');
    }

    private function changePassword(): void
    {
        $current = (string)($_POST['current_password'] ?? '');
        $new = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');
        $hash = $this->users->passwordHash((int)$this->user['id']);
        if (!$hash || !password_verify($current, $hash)) {
            throw new RuntimeException('Current password is incorrect.');
        }
        if (!Validator::password($new)) {
            throw new RuntimeException('New password must be at least ' . Validator::PASSWORD_MIN . ' characters.');
        }
        if ($new !== $confirm) {
            throw new RuntimeException('New password and confirmation do not match.');
        }
        $this->users->updatePassword((int)$this->user['id'], password_hash($new, PASSWORD_DEFAULT));
        flash('Password changed.');
    }

    // ================================================================= CSV export

    /** FR-M8: students.csv, enrollments.csv or academic.csv. Cells that start with = + - @ are neutralised (CSV injection). */
    public function export(string $type): never
    {
        $this->role('admin');
        $sets = [
            'students' => [['ID', 'Name', 'Email', 'Department', 'Year', 'Status'], $this->academic->studentsExport()],
            'enrollments' => [['ID', 'Student', 'Course code', 'Course', 'Credits', 'Status', 'Requested'], $this->academic->enrollmentsExport()],
            'academic' => [['ID', 'Student', 'Course code', 'Course', 'Credits', 'Midterm', 'Coursework', 'Final', 'Total', 'Grade', 'Lectures', 'Present', 'Late', 'Absent'], $this->academic->academicExport()],
        ];
        if (!isset($sets[$type])) {
            http_response_code(404);
            exit('Unknown report.');
        }
        [$header, $rows] = $sets[$type];
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="sis-' . $type . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, $header);
        foreach ($rows as $row) {
            fputcsv($out, array_map(static fn($c) => is_string($c) && preg_match('/^[=+\-@]/', $c) ? "'" . $c : $c, array_values($row)));
        }
        fclose($out);
        exit;
    }

    // ============================================================== page data (read)

    /** Numbers shown as badges in the side menu. */
    public function badges(): array
    {
        return match ($this->user['role']) {
            'admin' => ['enrollments' => $this->enrollments->pendingCount()],
            default => ['notifications' => $this->notifications->unread((int)$this->user['id'])],
        };
    }

    public function data(string $page): array
    {
        $method = 'page' . str_replace('_', '', ucwords($page, '_'));
        return method_exists($this, $method) ? $this->$method() : [];
    }

    private function pageDashboard(): array
    {
        $role = $this->user['role'];
        $uid = (int)$this->user['id'];
        if ($role === 'admin') {
            return [
                'stats' => [
                    ['Students', $this->students->count(), 'Registered students', '🎓'],
                    ['Teachers', $this->teachers->count(), 'Teaching staff', '👨‍🏫'],
                    ['Courses', $this->courses->count(), 'In the catalog', '📚'],
                    ['Pending enrollments', $this->enrollments->pendingCount(), 'Waiting for a decision', '⏳'],
                ],
                'recentStudents' => $this->students->search([], 5),
                'pending' => array_slice($this->enrollments->all('Pending'), 0, 5),
            ];
        }
        if ($role === 'teacher') {
            $tid = $this->teacherId();
            $att = $this->academic->teacherAttendance($tid);
            return [
                'stats' => [
                    ['My courses', count($this->courses->options($tid)), 'Assigned to you', '📚'],
                    ['My students', $this->enrollments->distinctStudentsOfTeacher($tid), 'In your courses', '🎓'],
                    ['Pending grades', $this->academic->pendingGradesForTeacher($tid), 'Students without marks', '📝'],
                    ['Attendance', $att === null ? '—' : $att . '%', 'Average in your courses', '✅'],
                ],
                'schedule' => $this->courses->scheduledOn($tid, date('D')),
                'announcements' => $this->announcements->visibleTo('teacher', $uid, 0, 3),
            ];
        }
        $sid = $this->studentId();
        $grades = $this->academic->studentGrades($sid);
        $gpa = Grading::gpa($grades);
        $att = $this->overallAttendance($this->academic->studentAttendance($sid));
        return [
            'stats' => [
                ['Enrolled courses', $this->enrollments->approvedCountForStudent($sid), 'Approved this term', '📚'],
                ['GPA', $gpa === null ? '—' : number_format($gpa, 2), 'Cumulative, out of 4.00', '⭐'],
                ['Attendance', $att === null ? '—' : $att . '%', 'Minimum is ' . Grading::MIN_ATTENDANCE . '%', '✅'],
                ['Pending requests', $this->enrollments->pendingCount($sid), 'Waiting for approval', '⏳'],
            ],
            'myCourses' => $grades,
            'announcements' => $this->announcements->visibleTo('student', $uid, $sid, 3),
        ];
    }

    private function overallAttendance(array $rows): ?float
    {
        $p = $l = $a = 0;
        foreach ($rows as $r) {
            $p += (int)$r['present'];
            $l += (int)$r['late'];
            $a += (int)$r['absent'];
        }
        return Grading::attendancePercent($p, $l, $a);
    }

    private function pageStudents(): array
    {
        if ($this->user['role'] === 'admin') {
            $f = $this->filters(['q', 'status', 'department_id']);
            $editId = (int)($_GET['edit'] ?? 0);
            return [
                'filters' => $f,
                'rows' => $this->students->search($f),
                'edit' => $editId ? $this->students->find($editId) : null,
                'departments' => $this->departments(),
            ];
        }
        $this->role('teacher');
        $options = $this->courses->options($this->teacherId());
        $course = $this->selectedCourse($options);
        $q = trim((string)($_GET['q'] ?? ''));
        return [
            'courses' => $options,
            'course' => $course,
            'q' => $q,
            'rows' => $course ? $this->academic->roster((int)$course['id'], $q) : [],
        ];
    }

    private function pageTeachers(): array
    {
        $this->role('admin');
        $f = $this->filters(['q', 'status', 'department_id']);
        $editId = (int)($_GET['edit'] ?? 0);
        return [
            'filters' => $f,
            'rows' => $this->teachers->search($f),
            'edit' => $editId ? $this->teachers->find($editId) : null,
            'departments' => $this->departments(),
        ];
    }

    private function pageCourses(): array
    {
        $role = $this->user['role'];
        $f = $this->filters(['q', 'status', 'department_id']);
        if ($role === 'admin') {
            $editId = (int)($_GET['edit'] ?? 0);
            return [
                'filters' => $f,
                'summary' => $this->courses->summary(),
                'rows' => $this->courses->search($f),
                'edit' => $editId ? $this->courses->find($editId) : null,
                'departments' => $this->departments(),
                'teachers' => $this->teacherOptions(),
                'prereqOptions' => $this->courses->options(),
            ];
        }
        if ($role === 'teacher') {
            return ['rows' => $this->courses->search([], $this->teacherId())];
        }
        $sid = $this->studentId();
        return [
            'filters' => $f,
            'rows' => $this->courses->catalogForStudent($sid, $f),
            'creditsUsed' => $this->enrollments->creditsUsed($sid),
            'departments' => $this->departments(),
        ];
    }

    private function pageMyCourses(): array
    {
        $this->role('student');
        $sid = $this->studentId();
        $all = $this->enrollments->forStudent($sid);
        return [
            'approved' => array_values(array_filter($all, static fn($r) => $r['status'] === 'Approved')),
            'requests' => $all,
            'creditsUsed' => $this->enrollments->creditsUsed($sid),
        ];
    }

    private function pageEnrollments(): array
    {
        $this->role('admin');
        $status = trim((string)($_GET['status'] ?? ''));
        return [
            'status' => $status,
            'rows' => $this->enrollments->all($status),
            'students' => $this->students->search(['status' => 'Active']),
            'courses' => $this->courses->options(null, true),
        ];
    }

    private function pageGrades(): array
    {
        if ($this->user['role'] === 'student') {
            $rows = [];
            $earned = 0;
            $best = null;
            $graded = 0;
            foreach ($this->academic->studentGrades($this->studentId()) as $r) {
                $r['points'] = Grading::points($r['grade']);
                $r['status'] = $r['grade'] === null ? 'Not graded' : (Grading::passed($r['grade']) ? 'Passed' : 'Failed');
                if ($r['grade'] !== null) {
                    $graded++;
                    if (Grading::passed($r['grade'])) {
                        $earned += (int)$r['credits'];
                    }
                    if ($best === null || $r['points'] > $best['points']) {
                        $best = $r;
                    }
                }
                $rows[] = $r;
            }
            $gpa = Grading::gpa($rows);
            return ['rows' => $rows, 'gpa' => $gpa, 'graded' => $graded, 'earned' => $earned, 'best' => $best ? $best['grade'] : null];
        }
        $options = $this->manageableCourses();
        $course = $this->selectedCourse($options);
        $old = $_SESSION['old_marks'] ?? null;
        unset($_SESSION['old_marks']);
        if ($old && $course && (int)$old['course'] !== (int)$course['id']) {
            $old = null;
        }
        return [
            'courses' => $options,
            'course' => $course,
            'roster' => $course ? $this->academic->roster((int)$course['id']) : [],
            'old' => $old,
        ];
    }

    private function pageAttendance(): array
    {
        if ($this->user['role'] === 'student') {
            $rows = [];
            foreach ($this->academic->studentAttendance($this->studentId()) as $r) {
                $r['percent'] = Grading::attendancePercent((int)$r['present'], (int)$r['late'], (int)$r['absent']);
                $r['at_risk'] = Grading::atRisk($r['percent']);
                $rows[] = $r;
            }
            return ['rows' => $rows, 'overall' => $this->overallAttendance($rows)];
        }
        $options = $this->manageableCourses();
        $course = $this->selectedCourse($options);
        $date = trim((string)($_GET['date'] ?? date('Y-m-d')));
        if (!Validator::date($date)) {
            $date = date('Y-m-d');
        }
        $cid = $course ? (int)$course['id'] : 0;
        return [
            'courses' => $options,
            'course' => $course,
            'date' => $date,
            'roster' => $cid ? $this->academic->roster($cid) : [],
            'statuses' => $cid ? $this->academic->statusesOn($cid, $date) : [],
            'history' => $cid ? $this->academic->lectureHistory($cid) : [],
        ];
    }

    private function pageTranscript(): array
    {
        $this->role('student');
        $rows = array_values(array_filter(
            $this->academic->studentGrades($this->studentId()),
            static fn($r) => $r['grade'] !== null
        ));
        foreach ($rows as &$r) {
            $r['points'] = Grading::points($r['grade']);
        }
        unset($r);
        $earned = 0;
        foreach ($rows as $r) {
            $earned += Grading::passed($r['grade']) ? (int)$r['credits'] : 0;
        }
        return [
            'profile' => $this->users->profile((int)$this->user['id']),
            'rows' => $rows,
            'gpa' => Grading::gpa($rows),
            'earned' => $earned,
        ];
    }

    private function pageAnnouncements(): array
    {
        $role = $this->user['role'];
        $uid = (int)$this->user['id'];
        return [
            'rows' => $this->announcements->visibleTo($role, $uid, $role === 'student' ? $this->studentId() : 0),
            'courseOptions' => $role === 'student' ? [] : $this->manageableCourses(),
        ];
    }

    private function pageNotifications(): array
    {
        $this->role('teacher', 'student');
        return ['rows' => $this->notifications->forUser((int)$this->user['id'])];
    }

    private function pageProfile(): array
    {
        return ['profile' => $this->users->profile((int)$this->user['id'])];
    }

    private function pageReports(): array
    {
        $this->role('admin');
        return [
            'stats' => [
                ['Students', $this->students->count()],
                ['Teachers', $this->teachers->count()],
                ['Courses', $this->courses->count()],
                ['Pending requests', $this->enrollments->pendingCount()],
            ],
            'byDepartment' => $this->academic->studentsByDepartment(),
            'enrollmentSummary' => $this->academic->enrollmentSummary(),
            'academicSummary' => $this->academic->academicSummary(),
        ];
    }

    private function departments(): array
    {
        return $this->db->query('SELECT id,name FROM departments ORDER BY name')->fetchAll();
    }

    private function teacherOptions(): array
    {
        return $this->db->query('SELECT t.id,u.name FROM teachers t JOIN users u ON u.id=t.user_id WHERE u.status="Active" ORDER BY u.name')->fetchAll();
    }
}
