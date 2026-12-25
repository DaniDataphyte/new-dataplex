# Dataplex Studio

Dataphyte staff can upload a CSV batch, map its columns and publish a numbered dataset release. Each published line chart edition uses a specific release. The chart’s main URL opens the latest edition, and the embed code points to the edition selected by the editor.

## Local setup

Install Composer and npm dependencies with `composer install` and `npm ci`. Copy `.env.example` to `.env`, configure a dedicated database and application URL, then run:

```sh
php artisan key:generate
php artisan migrate
npm run build
php artisan studio:staff editor@example.com
```

Serve the application through Herd or `php artisan serve`. The public library is at `/` and all accounts use `/login`. Visitors can create reader accounts at `/register`. The staff account command prompts for a password and grants access to `/studio`. Run `php artisan test` for the account and publishing workflow checks.

Password recovery starts at `/forgot-password`. Set `APP_URL` to the public application origin so reset links open the correct site. Local development uses Laravel’s log mailer. For inbox delivery configure a transactional mail transport and sender in the deployment environment. Reset links expire after 60 minutes and can be redeemed once.

## Try two editions

1. Sign in and create a public dataset. Record its source, coverage and unit. The CSV files in `examples/` contain synthetic health expenditure figures.
2. Upload `examples/health-2023.csv`. Review the records, map the columns for series, period and value, and publish release 1.
3. Choose the first release, enter a chart title and colour, and publish the line chart. Copy its edition-specific embed.
4. Upload `examples/health-2024.csv` to the same dataset and publish release 2. Choose the existing chart and the new release to publish edition 2.
5. Open the main chart URL to see both years. Open the first embed to see the original year.

Each batch can contain up to 10,000 records and must fit within 2 MB. Each combination of series and period must be unique across the cumulative release. Source files remain in private storage.

## Chart renderer

The Studio preview uses Vue and ECharts. Public line chart editions use the standalone renderer in `public/renderers/line-v1.js`. Routine Studio builds preserve that file. When introducing a different renderer for future publications, give it a new version and retain the earlier asset for existing embeds.
