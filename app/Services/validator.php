<?php
declare(strict_types=1);

namespace SIS\Services;

/** Server-side validation rules shared by every form (SRS BR-3, BR-6, BR-7). */
final class Validator
{
    public const PASSWORD_MIN = 8;
    public const NAME_MIN = 3;
    public const ATTENDANCE_STATUSES = ['Present', 'Late', 'Absent'];

    public static function email(string $email): bool
    {
        return filter_var(trim($email), FILTER_VALIDATE_EMAIL) !== false;
    }

    public static function name(string $name): bool
    {
        return mb_strlen(trim($name)) >= self::NAME_MIN;
    }

    public static function password(string $password): bool
    {
        return mb_strlen($password) >= self::PASSWORD_MIN;
    }

    /** Role implied by the e-mail domain, or null for an unsupported domain. */
    public static function roleFromEmail(string $email): ?string
    {
        $email = strtolower(trim($email));
        if (str_ends_with($email, '@sisstudent.edu')) {
            return 'student';
        }
        if (str_ends_with($email, '@sisteacher.edu')) {
            return 'teacher';
        }
        return null;
    }

    /** True when the e-mail domain is allowed for the given role (admins may use any valid e-mail). */
    public static function roleEmail(string $email, string $role): bool
    {
        if ($role === 'admin') {
            return self::email($email);
        }
        return self::email($email) && self::roleFromEmail($email) === $role;
    }

    /** Returns the mark as float when it is a number in [0, $max]; null when empty or invalid. */
    public static function mark(mixed $value, float $max): ?float
    {
        if ($value === null || $value === '' || !is_numeric($value)) {
            return null;
        }
        $number = (float)$value;
        return ($number >= 0 && $number <= $max) ? $number : null;
    }

    public static function attendanceStatus(string $status): bool
    {
        return in_array($status, self::ATTENDANCE_STATUSES, true);
    }

    /** A real calendar date in Y-m-d format. */
    public static function date(string $date): bool
    {
        $d = \DateTime::createFromFormat('Y-m-d', $date);
        return $d !== false && $d->format('Y-m-d') === $date;
    }
}
