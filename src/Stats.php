<?php

declare(strict_types=1);

namespace EgyptDevSalaries;

/**
 * Summary statistics for a set of salary rows.
 *
 * Every figure is reported with the number of rows behind it: with a small
 * sample, a median is a hint, not a market rate.
 */
final class Stats
{
    /**
     * @param list<array<string, string>> $rows
     *
     * @return array{count: int, median: int|null, p25: int|null, p75: int|null, min: int|null, max: int|null}
     */
    public static function summarize(array $rows): array
    {
        $values = array_map(static fn (array $row): int => (int) $row['monthly_salary_egp'], $rows);
        sort($values);

        if ($values === []) {
            return ['count' => 0, 'median' => null, 'p25' => null, 'p75' => null, 'min' => null, 'max' => null];
        }

        return [
            'count' => count($values),
            'median' => self::percentile($values, 50),
            'p25' => self::percentile($values, 25),
            'p75' => self::percentile($values, 75),
            'min' => $values[0],
            'max' => $values[count($values) - 1],
        ];
    }

    /**
     * @param list<array<string, string>> $rows
     *
     * @return array<string, array{count: int, median: int|null, p25: int|null, p75: int|null, min: int|null, max: int|null}>
     */
    public static function bySeniority(array $rows): array
    {
        $groups = [];

        foreach ($rows as $row) {
            $groups[$row['seniority']][] = $row;
        }

        $result = [];

        foreach (Validator::SENIORITY as $level) {
            if (isset($groups[$level])) {
                $result[$level] = self::summarize($groups[$level]);
            }
        }

        return $result;
    }

    /**
     * @param list<int> $sorted ascending values
     */
    private static function percentile(array $sorted, int $percentile): int
    {
        $count = count($sorted);
        $position = ($percentile / 100) * ($count - 1);
        $lower = (int) floor($position);
        $upper = (int) ceil($position);

        if ($lower === $upper) {
            return $sorted[$lower];
        }

        // Between two rows: interpolate, so an even-sized sample still has a
        // sensible median instead of snapping to one of the middle values.
        return (int) round($sorted[$lower] + ($sorted[$upper] - $sorted[$lower]) * ($position - $lower));
    }
}
