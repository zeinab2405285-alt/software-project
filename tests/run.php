<?php
declare(strict_types=1);

// Standalone unit tests (no database needed): php tests/run.php
require __DIR__ . '/../app/autoload.php';

use SIS\Services\Grading;
use SIS\Services\Validator;

$tests = [
    // Validator
    ['valid email', Validator::email('student@sisstudent.edu')],
    ['reject malformed email', !Validator::email('student-at-domain')],
    ['8 character password accepted (BR-6)', Validator::password('12345678')],
    ['7 character password rejected', !Validator::password('1234567')],
    ['name needs 3 characters', Validator::name('Ali') && !Validator::name('Al')],
    ['student domain gives student role', Validator::roleFromEmail('A@SisStudent.edu') === 'student'],
    ['teacher domain gives teacher role', Validator::roleFromEmail('a@sisteacher.edu') === 'teacher'],
    ['unknown domain has no role', Validator::roleFromEmail('a@example.com') === null],
    ['reject wrong student domain', !Validator::roleEmail('a@example.com', 'student')],
    ['teacher cannot use student domain', !Validator::roleEmail('a@sisstudent.edu', 'teacher')],
    ['midterm 20 accepted', Validator::mark('20', 20) === 20.0],
    ['midterm 21 rejected', Validator::mark('21', 20) === null],
    ['negative mark rejected', Validator::mark('-1', 30) === null],
    ['empty mark rejected', Validator::mark('', 50) === null],
    ['text mark rejected', Validator::mark('abc', 50) === null],
    ['attendance status', Validator::attendanceStatus('Late') && !Validator::attendanceStatus('Excused')],
    ['real date accepted', Validator::date('2026-12-18')],
    ['impossible date rejected', !Validator::date('2026-02-31')],
    // Grading (BR-3, BR-4)
    ['total of marks', Grading::total(18, 27, 45) === 90.0],
    ['90 is A-', Grading::letter(90) === 'A-'],
    ['100 is A+', Grading::letter(100) === 'A+'],
    ['77 is C+', Grading::letter(77) === 'C+'],
    ['60 is D', Grading::letter(60) === 'D'],
    ['59.99 is F', Grading::letter(59.99) === 'F'],
    ['A- = 3.7 points', Grading::points('A-') === 3.7],
    ['A+ = 4.0 points', Grading::points('A+') === 4.0],
    ['F = 0.0 points', Grading::points('F') === 0.0],
    ['unknown grade has no points', Grading::points('Z') === null],
    ['F is not a pass', !Grading::passed('F') && Grading::passed('D')],
    // GPA (FR-S11)
    ['GPA weighted by credits', Grading::gpa([['grade' => 'A+', 'credits' => 3], ['grade' => 'C+', 'credits' => 3]]) === 3.15],
    ['GPA credit weighting 4 vs 2', Grading::gpa([['grade' => 'A', 'credits' => 4], ['grade' => 'F', 'credits' => 2]]) === 2.67],
    ['GPA ignores ungraded', Grading::gpa([['grade' => null, 'credits' => 3], ['grade' => 'B', 'credits' => 3]]) === 3.0],
    ['GPA null when nothing graded', Grading::gpa([['grade' => null, 'credits' => 3]]) === null],
    // Attendance (BR-2)
    ['attendance counts late as attended', Grading::attendancePercent(3, 1, 0) === 100.0],
    ['attendance 3 of 5', Grading::attendancePercent(2, 1, 2) === 60.0],
    ['no lectures gives null', Grading::attendancePercent(0, 0, 0) === null],
    ['75% is not at risk', !Grading::atRisk(75.0)],
    ['74.9% is at risk', Grading::atRisk(74.9)],
];

$failed = 0;
foreach ($tests as [$name, $ok]) {
    echo ($ok ? 'PASS' : 'FAIL') . " - {$name}\n";
    $failed += $ok ? 0 : 1;
}
echo count($tests) . " tests, {$failed} failures.\n";
exit($failed ? 1 : 0);
