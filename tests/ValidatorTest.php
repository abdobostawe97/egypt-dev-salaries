<?php

declare(strict_types=1);

namespace EgyptDevSalaries\Tests;

use EgyptDevSalaries\Stats;
use EgyptDevSalaries\Validator;
use PHPUnit\Framework\TestCase;

final class ValidatorTest extends TestCase
{
    /**
     * @return array<string, string>
     */
    private function row(array $overrides = []): array
    {
        return array_merge([
            'role' => 'Backend Developer',
            'seniority' => 'mid',
            'city' => 'Cairo',
            'work_mode' => 'hybrid',
            'employment' => 'full-time',
            'monthly_salary_egp' => '35000',
            'reported_on' => '2026-11',
            'source' => 'offer-letter',
            'source_url' => '',
            'notes' => 'Laravel team',
        ], $overrides);
    }

    public function test_a_good_row_has_no_errors(): void
    {
        $this->assertSame([], Validator::validate($this->row()));
    }

    public function test_it_requires_every_column(): void
    {
        $errors = Validator::validate(['role' => 'Backend Developer']);

        $this->assertContains('missing column: seniority', $errors);
    }

    public function test_it_rejects_unknown_values(): void
    {
        $this->assertContains('seniority must be one of: junior, mid, senior, lead, principal', Validator::validate($this->row(['seniority' => 'boss'])));
        $this->assertContains('work_mode must be one of: onsite, hybrid, remote', Validator::validate($this->row(['work_mode' => 'sometimes'])));
        $this->assertContains('source must be one of: self-reported, offer-letter, payslip, survey, recruiter', Validator::validate($this->row(['source' => 'trust me'])));
    }

    public function test_it_rejects_an_implausible_salary(): void
    {
        $this->assertContains(
            'monthly_salary_egp must be between 2000 and 1000000 EGP; 350 looks like a typo',
            Validator::validate($this->row(['monthly_salary_egp' => '350'])),
        );
        $this->assertContains('monthly_salary_egp must be a whole number of EGP', Validator::validate($this->row(['monthly_salary_egp' => '35k'])));
    }

    public function test_it_rejects_a_future_or_malformed_date(): void
    {
        $this->assertContains('reported_on must be YYYY-MM', Validator::validate($this->row(['reported_on' => '2026-11-01'])));
        $this->assertContains('reported_on cannot be in the future', Validator::validate($this->row(['reported_on' => '2099-01'])));
    }

    public function test_it_rejects_personal_details(): void
    {
        $errors = Validator::validate($this->row(['notes' => 'ask me at someone@example.com']));

        $this->assertContains('notes must not contain an email address or a handle', $errors);
    }

    public function test_it_parses_the_csv_file(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'salaries') . '.csv';
        file_put_contents($path, implode(',', Validator::COLUMNS) . "\n");
        file_put_contents($path, "Backend Developer,mid,Cairo,hybrid,full-time,35000,2026-11,offer-letter,,Laravel team\n", FILE_APPEND);

        $result = Validator::parseCsv($path);
        @unlink($path);

        $this->assertSame([], $result['errors']);
        $this->assertCount(1, $result['rows']);
        $this->assertSame('35000', $result['rows'][0]['monthly_salary_egp']);
    }

    public function test_it_reports_a_bad_line_number(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'salaries') . '.csv';
        file_put_contents($path, implode(',', Validator::COLUMNS) . "\n");
        file_put_contents($path, "Backend Developer,boss,Cairo,hybrid,full-time,35000,2026-11,offer-letter,,x\n", FILE_APPEND);

        $result = Validator::parseCsv($path);
        @unlink($path);

        $this->assertContains('line 2: seniority must be one of: junior, mid, senior, lead, principal', $result['errors']);
    }

    public function test_the_repository_dataset_is_valid(): void
    {
        $result = Validator::parseCsv(__DIR__ . '/../data/salaries.csv');

        $this->assertSame([], $result['errors']);
    }
}
