<?php
declare(strict_types=1);

namespace SIS\Services;

/** Marks, letter grades, grade points, GPA and attendance maths (SRS BR-2 to BR-4, FR-S10 to FR-S12). */
final class Grading
{
    public const MIDTERM_MAX = 20;
    public const COURSEWORK_MAX = 30;
    public const FINAL_MAX = 50;
    public const MIN_ATTENDANCE = 75;

    /** BR-4 grade points. */
    private const POINTS = [
        'A+' => 4.0, 'A' => 4.0, 'A-' => 3.7,
        'B+' => 3.3, 'B' => 3.0, 'B-' => 2.7,
        'C+' => 2.3, 'C' => 2.0, 'C-' => 1.7,
        'D+' => 1.3, 'D' => 1.0, 'F' => 0.0,
    ];

    /** Minimum total (out of 100) for each letter; anything lower is F. */
    private const THRESHOLDS = [
        [97, 'A+'], [93, 'A'], [90, 'A-'], [87, 'B+'], [83, 'B'], [80, 'B-'],
        [77, 'C+'], [73, 'C'], [70, 'C-'], [67, 'D+'], [60, 'D'],
    ];

    public static function total(float $midterm, float $coursework, float $final): float
    {
        return round($midterm + $coursework + $final, 2);
    }

    public static function letter(float $total): string
    {
        foreach (self::THRESHOLDS as [$min, $letter]) {
            if ($total >= $min) {
                return $letter;
            }
        }
        return 'F';
    }

    public static function points(?string $letter): ?float
    {
        return $letter === null ? null : (self::POINTS[strtoupper($letter)] ?? null);
    }

    public static function passed(?string $letter): bool
    {
        return $letter !== null && strtoupper($letter) !== 'F' && isset(self::POINTS[strtoupper($letter)]);
    }

    /**
     * Credit-weighted GPA. Each row needs 'grade' and 'credits'; rows without a grade are ignored.
     * Returns null when nothing has been graded yet.
     */
    public static function gpa(array $rows): ?float
    {
        $weighted = 0.0;
        $credits = 0;
        foreach ($rows as $row) {
            $points = self::points($row['grade'] ?? null);
            if ($points === null) {
                continue;
            }
            $weighted += $points * (int)$row['credits'];
            $credits += (int)$row['credits'];
        }
        return $credits > 0 ? round($weighted / $credits, 2) : null;
    }

    /** Attendance percentage: Present and Late count as attended. Null when no lectures were recorded. */
    public static function attendancePercent(int $present, int $late, int $absent): ?float
    {
        $total = $present + $late + $absent;
        return $total > 0 ? round((($present + $late) / $total) * 100, 1) : null;
    }

    public static function atRisk(?float $percent): bool
    {
        return $percent !== null && $percent < self::MIN_ATTENDANCE;
    }
}
