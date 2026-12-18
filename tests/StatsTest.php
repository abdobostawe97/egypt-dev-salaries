<?php

declare(strict_types=1);

namespace EgyptDevSalaries\Tests;

use EgyptDevSalaries\Stats;
use PHPUnit\Framework\TestCase;

final class StatsTest extends TestCase
{
    /**
     * @param list<int> $salaries
     *
     * @return list<array<string, string>>
     */
    private function rows(array $salaries, string $seniority = 'mid'): array
    {
        return array_map(static fn (int $salary): array => [
            'seniority' => $seniority,
            'monthly_salary_egp' => (string) $salary,
        ], $salaries);
    }

    public function test_it_summarizes_an_odd_number_of_rows(): void
    {
        $summary = Stats::summarize($this->rows([30000, 50000, 40000]));

        $this->assertSame(3, $summary['count']);
        $this->assertSame(40000, $summary['median']);
        $this->assertSame(30000, $summary['min']);
        $this->assertSame(50000, $summary['max']);
    }

    public function test_it_handles_an_empty_dataset(): void
    {
        $this->assertSame(
            ['count' => 0, 'median' => null, 'p25' => null, 'p75' => null, 'min' => null, 'max' => null],
            Stats::summarize([]),
        );
    }

    public function test_it_groups_by_seniority(): void
    {
        $rows = array_merge($this->rows([20000], 'junior'), $this->rows([40000, 60000], 'senior'));
        $grouped = Stats::bySeniority($rows);

        $this->assertSame(['junior', 'senior'], array_keys($grouped));
        $this->assertSame(1, $grouped['junior']['count']);
        $this->assertSame(50000, $grouped['senior']['median']);
    }
}
