# Ticket Triage

A small Laravel 13 app that uses an AI model to triage support tickets. When a ticket comes in, a queued job sends it to DigitalOcean Gradient AI serverless inference, which returns:

- a **category**: billing, bug, account, feature request or other
- a **priority**: low, medium, high or urgent
- a **one-line summary**

If the model returns invalid JSON or the API call fails, the job retries once. If that fails too, the ticket is marked for manual review.

> DigitalOcean's documentation now calls this product **Inference**. It is the same service: look for "Serverless Inference" in the docs.

## Requirements

- PHP 8.3 or later with the SQLite extension
- Composer
- A DigitalOcean account with a model access key

## Setup

Clone the project and install it:

```bash
git clone https://github.com/afeefiqbal/ticket-triage.git
cd ticket-triage
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
```

Create a key on the [Model Access Keys](https://cloud.digitalocean.com/model-studio/manage-keys) page of the DigitalOcean control panel. Give it access to the model you plan to use. The key is shown only once, so copy it straight into `.env`:

```dotenv
GRADIENT_API_KEY=your-model-access-key
```

### Environment keys

| Key | Required | Default | Purpose |
| --- | --- | --- | --- |
| `GRADIENT_API_KEY` | Yes | none | Your model access key |
| `GRADIENT_MODEL` | No | `mistral-3-14B` | ID of the model to use |
| `GRADIENT_BASE_URL` | No | `https://inference.do-ai.run/v1` | Base URL of the API |

`.env` is in `.gitignore`. Never commit it or put a real key in `.env.example`.

To see which model IDs are available:

```bash
curl https://inference.do-ai.run/v1/models -H "Authorization: Bearer your-model-access-key"
```

## Run the app

Start the web server:

```bash
php artisan serve
```

In a second terminal, start the queue worker. Tickets stay on "Waiting for triage" until it runs:

```bash
php artisan queue:work
```

Open <http://localhost:8000> and submit a test ticket, or create 20 sample tickets:

```bash
php artisan tickets:seed-samples
```

Each ticket makes one paid API call, or two if the first attempt fails. Refresh the page to see results as they arrive.

Restart the worker after changing `.env` or any code, because it keeps the old version in memory.

## Run the report

```bash
php artisan tickets:triage-report
```

It prints the number of tickets in each category and priority, how many are waiting or need manual review, and the average triage time. Triage time runs from when the ticket was submitted to when its result was saved, so it includes time spent in the queue.

## Run the tests

```bash
php artisan test
```

The tests use `FakeTriager` and never call the real API, so they need no key.

## How it works

| File | Role |
| --- | --- |
| `app/Models/Ticket.php` | Dispatches the job when a ticket is created |
| `app/Jobs/TriageTicket.php` | Runs triage, retries once, then marks the ticket for review |
| `app/Triage/TicketTriager.php` | The interface the job depends on |
| `app/Triage/GradientTriager.php` | Holds the prompt and calls the API |
| `app/Triage/FakeTriager.php` | Returns scripted replies in tests |
| `app/Triage/TriageResult.php` | Validates the model's JSON |

The customer's email address is not sent to the model, but the subject and message are.

## Troubleshooting

**Every ticket says "Needs manual review".** The reason is in `storage/logs/laravel.log`. The usual causes are a missing or wrong key, or a key without access to the chosen model. Tickets already marked for review are not retried automatically.

**Every ticket says "Waiting for triage".** The queue worker is not running.

## Before you deploy

The ticket page has no login and shows customer email addresses. Put it behind authentication before you use it with real tickets.
