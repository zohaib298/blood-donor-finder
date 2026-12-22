# Blood Donor Finder

Choose a blood group and an area, see which donors nearby can give today, ask them, and watch the answers come in.

**Live demo:** https://blood-donor-finder-pk.vercel.app

> **This is a demo.** Every donor and request in it is invented. If you need blood, ask the hospital's blood bank or call the Pakistan Red Crescent on 1030.

## What it does

- **Finds donors who can really give.** Same group first, then other groups whose red cells are compatible (`app/Support/BloodGroup.php`), nearest first. Donors who gave in the last 12 weeks are left out until they are ready.
- **Asks them.** A request goes to up to three donors per bag. Answers appear on the page as they arrive; the patient's family confirms who should come until every bag is covered.
- **Donor card.** Make a card, see which open requests nearby you can help, offer to come, record a donation, pause, or delete it.
- **Protects donors.** Lists show a first name and a neighbourhood, never a phone number. "Use my location" picks the neighbourhood on the device; the exact position is never sent to the server.
- **Islamabad and Rawalpindi share donors**, as people there would expect.

## How the demo works

Answers from donors are simulated by `app/Support/Replies.php`, a pure function of the request and the clock, so there is no background worker. What a visitor types is kept in their own encrypted cookie for a day (`app/Support/Visitor.php`) and is never shown to anyone else.

Before real use it would need: phone verification for donors, real notifications (SMS or WhatsApp) in place of `Replies`, and a permanent database.

## Rules used

| Rule | Value | Source |
| --- | --- | --- |
| Rest between whole-blood donations | 12 weeks | [Punjab Blood Transfusion Authority](https://pbta.punjab.gov.pk/node/33) |
| Age and weight | 18 to 65, at least 50 kg | [WHO](https://www.who.int/campaigns/world-blood-donor-day/who-can-give-blood) |

The blood bank always makes the final decision and cross-matches before a transfusion.

## Stack

Laravel 13, PHP 8.3, SQLite, Blade, Tailwind CSS 4, vanilla JavaScript, PHPUnit

## Run it locally

```bash
composer install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
npm install && npm run build
php artisan serve
```

Tests: `php artisan test`. They check the full compatibility table, rest periods, distance order, the request flow and that one visitor cannot open another's request.

Area positions © OpenStreetMap contributors (ODbL). Fonts: Archivo and Noto Nastaliq Urdu (OFL).

Built by [Zohaib Mustafa](https://portfolio-lilac-ten-70.vercel.app).
