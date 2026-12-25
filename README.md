# Economic Indicators API

A demo REST API for U.S. economic indicators (GDP, CPI, unemployment and others) with an accessible page that shows the data as a chart and a table.

## Screenshots

![Unemployment rate page: date filters, quick range buttons and a line chart from 2000 to November 2026, peaking at 14.8 percent in April 2020](docs/screenshots/unemployment-rate.png)

![Consumer Price Index page: a line chart rising from 169.30 in January 2000 to 337.20 in November 2026](docs/screenshots/consumer-price-index.png)

Source: U.S. Bureau of Labor Statistics, retrieved 2026-12-25.

## Data

| Indicators | Data |
|---|---|
| CPI, unemployment rate, nonfarm payrolls | Real, once you run the import below |
| GDP, jobless claims, federal funds rate, 10-year Treasury | **Synthetic**: a repeatable random walk, not economic data |

A fresh install has synthetic numbers for everything. To replace the first three with real figures since 2000:

```bash
php artisan indicators:import
```

They come from the [U.S. Bureau of Labor Statistics public API](https://www.bls.gov/developers/), which needs no key. Each run makes 3 requests of the 25 allowed per day, picks up revisions, and removes points that BLS does not publish. It also runs daily through Laravel's scheduler, which Docker Compose starts for you; elsewhere, run `php artisan schedule:work` or add the usual cron entry.

BLS.gov cannot vouch for the data or analyses derived from these data after the data have been retrieved from BLS.gov.

## Stack

PHP 8.4+, Laravel 13, Sanctum, PostgreSQL 18, FrankenPHP, Docker, GitHub Actions.

## Quick start with Docker

```bash
echo "APP_KEY=base64:$(openssl rand -base64 32)" > .env
docker compose up -d --build
docker compose exec app php artisan migrate --seed
docker compose exec app php artisan indicators:import   # optional, real data
```

- Page: http://localhost:8080/indicators
- API: http://localhost:8080/api/indicators

## Without Docker

Needs PHP 8.4+ and Composer. Uses SQLite.

```bash
composer setup
composer dev     # http://localhost:8000
```

## API

Reading is public. Writing needs a token. Every client gets 60 requests per minute, and 5 token requests per minute.

| Method | Path | Token |
|---|---|---|
| GET | `/api/indicators` | |
| GET | `/api/indicators/{code}` | |
| POST, PUT, PATCH, DELETE | `/api/indicators[/{code}]` | yes |
| GET | `/api/indicators/{code}/data-points` | |
| GET | `/api/indicators/{code}/data-points.csv` | |
| GET | `/api/indicators/{code}/data-points/{id}` | |
| POST, PUT, PATCH, DELETE | `/api/indicators/{code}/data-points[/{id}]` | yes |
| POST | `/api/tokens` | |
| DELETE | `/api/tokens/current` | yes |

Data points accept `from` and `to` (inclusive, `YYYY-MM-DD`), `order` (`asc` or `desc`), `per_page` (up to 500) and `page`. The CSV takes the same `from`, `to` and `order`, and returns the whole range, oldest first by default. JSON values are strings, to keep their decimal precision.

```bash
curl 'http://localhost:8080/api/indicators/CPI/data-points?from=2024-01-01&order=asc'

# The demo user exists only when APP_ENV is local or testing
curl -X POST http://localhost:8080/api/tokens \
  -d email=demo@example.com -d password=password

curl -X POST http://localhost:8080/api/indicators/CPI/data-points \
  -H "Authorization: Bearer $TOKEN" -d observed_on=2026-01-01 -d value=325.1
```

Tokens expire after 30 days. There is no public registration, and any user can edit all data. Create users with:

```bash
php artisan user:create someone@example.com
```

## Development

```bash
composer test         # SQLite in memory; CI uses PostgreSQL
composer lint         # Pint
composer analyse      # PHPStan level 8
```

## License

[AGPL-3.0](LICENSE)
