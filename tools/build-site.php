<?php

declare(strict_types=1);

use EgyptDevSalaries\Stats;
use EgyptDevSalaries\Validator;

require __DIR__ . '/../bootstrap.php';

$dataPath = __DIR__ . '/../data/salaries.csv';
$outputPath = __DIR__ . '/../site/index.html';

$result = Validator::parseCsv($dataPath);

if ($result['errors'] !== []) {
    fwrite(STDERR, "Refusing to build the site from invalid data:\n");

    foreach ($result['errors'] as $error) {
        fwrite(STDERR, "  - {$error}\n");
    }

    exit(1);
}

$rows = $result['rows'];
$overall = Stats::summarize($rows);
$bySeniority = Stats::bySeniority($rows);
$updated = date('Y-m-d');

$money = static fn (?int $value): string => $value === null ? '—' : number_format($value) . ' EGP';

$seniorityRows = '';

foreach ($bySeniority as $level => $summary) {
    $seniorityRows .= sprintf(
        "<tr><td>%s</td><td>%d</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td></tr>\n",
        htmlspecialchars($level),
        $summary['count'],
        $money($summary['p25']),
        $money($summary['median']),
        $money($summary['p75']),
        $money($summary['min']) . ' – ' . $money($summary['max']),
    );
}

$dataRows = '';

foreach ($rows as $row) {
    $dataRows .= sprintf(
        "<tr><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td></tr>\n",
        htmlspecialchars($row['role']),
        htmlspecialchars($row['seniority']),
        htmlspecialchars($row['city']),
        htmlspecialchars($row['work_mode']),
        htmlspecialchars($row['employment']),
        number_format((int) $row['monthly_salary_egp']),
        htmlspecialchars($row['reported_on']),
    );
}

$emptyNote = $rows === []
    ? '<p class="empty"><strong>No rows yet.</strong> The dataset is open for submissions: every row needs a source, and the numbers are published only after review.</p>'
    : '';

$html = <<<HTML
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Developer salaries in Egypt</title>
<style>
  :root { color-scheme: light dark; }
  body { font: 16px/1.55 system-ui, -apple-system, Segoe UI, sans-serif; margin: 0 auto; max-width: 900px; padding: 2rem 1.25rem; }
  h1 { font-size: 1.6rem; margin-bottom: .25rem; }
  .meta { color: #666; margin-top: 0; }
  table { border-collapse: collapse; width: 100%; margin: 1.25rem 0; font-size: .95rem; }
  th, td { border-bottom: 1px solid #ddd; padding: .5rem .4rem; text-align: left; }
  th { background: #f6f6f6; }
  .cards { display: flex; gap: 1rem; flex-wrap: wrap; margin: 1.5rem 0; }
  .card { border: 1px solid #ddd; border-radius: 8px; padding: .75rem 1rem; min-width: 150px; }
  .card b { display: block; font-size: 1.3rem; }
  .empty { background: #fff8e1; border: 1px solid #ffe082; padding: .75rem 1rem; border-radius: 8px; }
  footer { margin-top: 2rem; color: #666; font-size: .85rem; }
</style>
</head>
<body>
<h1>Developer salaries in Egypt</h1>
<p class="meta">Monthly gross pay in EGP. Last built {$updated}. {$overall['count']} rows.</p>

{$emptyNote}

<div class="cards">
  <div class="card"><b>{$money($overall['median'])}</b>median</div>
  <div class="card"><b>{$money($overall['p25'])}</b>25th percentile</div>
  <div class="card"><b>{$money($overall['p75'])}</b>75th percentile</div>
</div>

<h2>By seniority</h2>
<table>
<thead><tr><th>Seniority</th><th>Rows</th><th>25th</th><th>Median</th><th>75th</th><th>Range</th></tr></thead>
<tbody>
{$seniorityRows}</tbody>
</table>

<h2>Every row</h2>
<table>
<thead><tr><th>Role</th><th>Seniority</th><th>City</th><th>Mode</th><th>Employment</th><th>Monthly EGP</th><th>Reported</th></tr></thead>
<tbody>
{$dataRows}</tbody>
</table>

<footer>
  Self-reported and offer-letter figures, each with a source recorded in
  <code>data/salaries.csv</code>. No company names and no personal details are
  published. A small sample is a hint, not a market rate: read the row count
  before you read the median.
</footer>
</body>
</html>
HTML;

if (! is_dir(dirname($outputPath))) {
    mkdir(dirname($outputPath), 0777, true);
}

file_put_contents($outputPath, $html . "\n");

printf("Wrote %s from %d rows\n", $outputPath, $overall['count']);
