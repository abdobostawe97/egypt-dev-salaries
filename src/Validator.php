<?php

declare(strict_types=1);

namespace EgyptDevSalaries;

/**
 * Validates one row of data/salaries.csv.
 *
 * The rules exist to keep the dataset useful and safe to publish: no
 * identifying details, a real source for every number, and a plausible
 * salary range so a typo does not skew the medians.
 */
final class Validator
{
    public const COLUMNS = [
        'role',
        'seniority',
        'city',
        'work_mode',
        'employment',
        'monthly_salary_egp',
        'reported_on',
        'source',
        'source_url',
        'notes',
    ];

    public const SENIORITY = ['junior', 'mid', 'senior', 'lead', 'principal'];

    public const WORK_MODES = ['onsite', 'hybrid', 'remote'];

    public const EMPLOYMENT = ['full-time', 'part-time', 'contract', 'freelance'];

    public const SOURCES = ['self-reported', 'offer-letter', 'payslip', 'survey', 'recruiter'];

    /**
     * Plausible monthly salary range in EGP, used only to catch typos.
     */
    public const MIN_SALARY = 2000;

    public const MAX_SALARY = 1000000;

    /**
     * @param array<string, string> $row
     *
     * @return list<string> the problems found; empty means the row is valid
     */
    public static function validate(array $row, string $today = 'now'): array
    {
        $errors = [];

        foreach (self::COLUMNS as $column) {
            if (! array_key_exists($column, $row)) {
                $errors[] = "missing column: {$column}";
            }
        }

        if ($errors !== []) {
            return $errors;
        }

        $row = array_map(static fn (string $value): string => trim($value), $row);

        if ($row['role'] === '') {
            $errors[] = 'role is required';
        }

        if (! in_array($row['seniority'], self::SENIORITY, true)) {
            $errors[] = 'seniority must be one of: ' . implode(', ', self::SENIORITY);
        }

        if ($row['city'] === '') {
            $errors[] = 'city is required';
        }

        if (! in_array($row['work_mode'], self::WORK_MODES, true)) {
            $errors[] = 'work_mode must be one of: ' . implode(', ', self::WORK_MODES);
        }

        if (! in_array($row['employment'], self::EMPLOYMENT, true)) {
            $errors[] = 'employment must be one of: ' . implode(', ', self::EMPLOYMENT);
        }

        if (! in_array($row['source'], self::SOURCES, true)) {
            $errors[] = 'source must be one of: ' . implode(', ', self::SOURCES);
        }

        $salary = $row['monthly_salary_egp'];

        if (! preg_match('/^\d+$/', $salary)) {
            $errors[] = 'monthly_salary_egp must be a whole number of EGP';
        } else {
            $amount = (int) $salary;

            if ($amount < self::MIN_SALARY || $amount > self::MAX_SALARY) {
                $errors[] = sprintf(
                    'monthly_salary_egp must be between %d and %d EGP; %d looks like a typo',
                    self::MIN_SALARY,
                    self::MAX_SALARY,
                    $amount,
                );
            }
        }

        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $row['reported_on'])) {
            $errors[] = 'reported_on must be YYYY-MM';
        } elseif (strtotime($row['reported_on'] . '-01') > strtotime(date('Y-m-01', strtotime($today)))) {
            $errors[] = 'reported_on cannot be in the future';
        }

        if ($row['source_url'] !== '' && filter_var($row['source_url'], FILTER_VALIDATE_URL) === false) {
            $errors[] = 'source_url must be a valid URL when given';
        }

        foreach (self::COLUMNS as $column) {
            if (str_contains($row[$column], '@')) {
                $errors[] = "{$column} must not contain an email address or a handle";
            }
        }

        return $errors;
    }

    /**
     * Parse a CSV file into rows keyed by column name.
     *
     * @return array{rows: list<array<string, string>>, errors: list<string>}
     */
    public static function parseCsv(string $path): array
    {
        $handle = fopen($path, 'rb');

        if ($handle === false) {
            return ['rows' => [], 'errors' => ["cannot read {$path}"]];
        }

        $header = fgetcsv($handle);

        if ($header === false || $header === [null]) {
            fclose($handle);

            return ['rows' => [], 'errors' => ['the CSV file is empty']];
        }

        $errors = [];

        foreach (self::COLUMNS as $column) {
            if (! in_array($column, $header, true)) {
                $errors[] = "the header is missing the column {$column}";
            }
        }

        if ($errors !== []) {
            fclose($handle);

            return ['rows' => [], 'errors' => $errors];
        }

        $rows = [];
        $line = 1;

        while (($values = fgetcsv($handle)) !== false) {
            $line++;

            if ($values === [null]) {
                continue;
            }

            if (count($values) !== count($header)) {
                $errors[] = "line {$line}: expected " . count($header) . ' columns, got ' . count($values);

                continue;
            }

            $row = array_combine($header, $values);

            foreach (self::validate($row) as $error) {
                $errors[] = "line {$line}: {$error}";
            }

            $rows[] = $row;
        }

        fclose($handle);

        return ['rows' => $rows, 'errors' => $errors];
    }
}
