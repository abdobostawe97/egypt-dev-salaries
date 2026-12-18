# Developer salaries in Egypt

An open dataset of developer salaries in Egypt, with the rules and the tooling that keep it honest: a CSV format, a validator, and a static site built from the data.

**The dataset is empty on purpose.** No number is published here that someone could not point to a source for. This repository ships the structure, the contribution process and the site; the rows arrive from contributors and from published surveys, each with its source recorded.

```bash
php tools/validate.php     # check data/salaries.csv
php tools/build-site.php   # regenerate site/index.html from the data
```

## Why the bar is high

Salary data is easy to fake and easy to misread. A leaked number with no source, or a median built from four rows, is worse than no number at all, because people make career decisions on it. So every row carries a source, personal details are rejected, and the site always shows how many rows stand behind each figure.

## The format

One row per report, in `data/salaries.csv`:

| Column | Allowed values | Notes |
| --- | --- | --- |
| `role` | free text | "Backend Developer", "Flutter Developer", ... |
| `seniority` | `junior`, `mid`, `senior`, `lead`, `principal` | |
| `city` | free text | where the job is based, not where the person lives |
| `work_mode` | `onsite`, `hybrid`, `remote` | |
| `employment` | `full-time`, `part-time`, `contract`, `freelance` | |
| `monthly_salary_egp` | whole number | gross monthly pay in EGP |
| `reported_on` | `YYYY-MM` | when the figure was reported, never in the future |
| `source` | `self-reported`, `offer-letter`, `payslip`, `survey`, `recruiter` | how the number is known |
| `source_url` | optional URL | the survey or posting the number comes from, when public |
| `notes` | optional free text | stack, team size, anything useful and non-identifying |

The validator rejects: a missing column, an unknown `seniority`/`work_mode`/`employment`/`source`, a salary outside 2,000–1,000,000 EGP per month (a typo guard, not a judgment), a malformed or future `reported_on`, a bad `source_url`, and any field containing `@`.

No names, no email addresses, no company names, no employee handles. A row that identifies a person or an employer will not be merged.

## Contributing a row

Open the "Report a salary" issue form. It asks for exactly the columns above. A maintainer validates it, adds it to the CSV with a pull request, and the site rebuilds from the merged file.

Guidelines:

- Report gross monthly pay in EGP, before tax, as stated in the offer or payslip.
- One row per person per role. Do not report the same job twice.
- If you are reporting someone else's number, say so in `notes` and give the source.
- If the number is from a public survey, put the survey URL in `source_url` and use `survey`.
- Do not include a company name, a manager's name, or anything that identifies a colleague.

## The site

`tools/build-site.php` writes `site/index.html`: the row count, the overall median and quartiles, a breakdown by seniority, and every row in a table. It refuses to build from invalid data. With zero rows it says so, rather than showing an empty chart.

## Why the numbers are monthly and gross

Because that is what an offer letter states in Egypt, and because converting to annual pay invites a guess about bonus months that the reporter did not give. Quarterly and annual figures can be derived by the reader.

## Tests

```bash
composer install
composer test
```

The suite covers every validation rule, CSV parsing (including line numbers in errors), and the statistics, including the even-sized median and the empty dataset.

## What this is not

- Not an official source. Nothing here comes from the Egyptian Tax Authority, CAPMAS or any government body.
- Not a salary survey with a sampling method. It is a collection of sourced reports, and it will stay biased toward the people who choose to contribute.
- Not a place to name employers or compare named companies.

## License

MIT for the code and the site. The data is published under [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/): use it, cite the repository.
