<?php
declare(strict_types=1);

// Role => page key => [label, icon]. Only pages listed here are reachable by that role (FR-A10, NFR-S1).
return [
    'admin' => [
        'dashboard' => ['Dashboard', '🏠'], 'students' => ['Students', '🎓'], 'teachers' => ['Teachers', '👨‍🏫'],
        'courses' => ['Courses', '📚'], 'enrollments' => ['Enrollments', '📝'], 'grades' => ['Grades', '⭐'],
        'attendance' => ['Attendance', '✅'], 'reports' => ['Reports', '📊'], 'announcements' => ['Announcements', '📢'],
        'profile' => ['Profile', '👤'],
    ],
    'teacher' => [
        'dashboard' => ['Dashboard', '🏠'], 'courses' => ['My Courses', '📚'], 'students' => ['Students', '🎓'],
        'grades' => ['Enter Grades', '⭐'], 'attendance' => ['Take Attendance', '✅'], 'announcements' => ['Announcements', '📢'],
        'notifications' => ['Notifications', '🔔'], 'profile' => ['Profile', '👤'],
    ],
    'student' => [
        'dashboard' => ['Dashboard', '🏠'], 'courses' => ['Course Registration', '📚'], 'my_courses' => ['My Courses', '📖'],
        'grades' => ['My Grades', '⭐'], 'attendance' => ['My Attendance', '✅'], 'transcript' => ['Transcript', '📄'],
        'announcements' => ['Announcements', '📢'], 'notifications' => ['Notifications', '🔔'], 'profile' => ['My Profile', '👤'],
    ],
];
