<?php
declare(strict_types=1);

namespace SIS\Services;

use RuntimeException;
use SIS\Models\CourseRepository;
use SIS\Models\EnrollmentRepository;

/** Registration rules: active course, no duplicate, prerequisite done, 18-credit limit, free seat (FR-S5 to FR-S7, BR-1). */
final class EnrollmentPolicy
{
    public const MAX_CREDITS = 18;

    public function __construct(private CourseRepository $courses, private EnrollmentRepository $enrollments)
    {
    }

    /** Throws RuntimeException with a user-facing message when the request is not allowed; returns the course otherwise. */
    public function assertCanRequest(int $studentId, int $courseId): array
    {
        $course = $this->courses->find($courseId);
        if (!$course || $course['status'] !== 'Active') {
            throw new RuntimeException('Course is unavailable.');
        }

        $existing = $this->enrollments->findFor($studentId, $courseId);
        if ($existing && in_array($existing['status'], ['Pending', 'Approved'], true)) {
            throw new RuntimeException('You already have a ' . strtolower($existing['status']) . ' request for ' . $course['course_code'] . '.');
        }

        if ($course['prerequisite_id'] && !$this->enrollments->hasApproved($studentId, (int)$course['prerequisite_id'])) {
            throw new RuntimeException('Prerequisite not completed: you must first take ' . $course['prereq_code'] . ' · ' . $course['prereq_title'] . '.');
        }

        $used = $this->enrollments->creditsUsed($studentId);
        if ($used + (int)$course['credits'] > self::MAX_CREDITS) {
            throw new RuntimeException(sprintf(
                'Credit limit exceeded: you have %d / %d credit hours and %s adds %d.',
                $used, self::MAX_CREDITS, $course['course_code'], $course['credits']
            ));
        }

        if ($this->enrollments->approvedCount($courseId) >= (int)$course['capacity']) {
            throw new RuntimeException('This course is full.');
        }
        return $course;
    }
}
