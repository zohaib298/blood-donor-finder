# Blood Donor Finder

Choose a blood group and an area, see which donors nearby can give today, ask them, and watch the answers come in.

**Live demo:** https://blood-donor-finder-pk.vercel.app

> **This is a demo.** Every donor and request in it is invented. If you need blood, ask the hospital's blood bank or call the Pakistan Red Crescent on 1030.

## What it does

- **Reads WhatsApp messages.** Paste "Urgent B+ needed, 2 bottles, Shifa International Islamabad, tomorrow" and the form fills itself: group, bags, hospital, area and time. It is rule-based (`app/Support/MessageReader.php`), so it is instant and free, and it says what is missing instead of guessing.
- **Finds donors who can really give.** Compatible groups only (`BloodGroup.php`), and nobody who gave in the last 12 weeks. Each donor gets a match score from distance, blood group and how often they answer (`Matcher.php`).
- **Widens the search by itself.** A request starts within 5 km. If too few people say yes, it goes to 12 km, then 40 km, and stops as soon as every bag has a donor (`Dispatch.php`). Every step is listed on the page.
- **Shows it live.** Answers arrive on the page and on a map, with a ring for how far the search has gone.
- **Contact one donor.** Write to anyone on the list. Once they agree, their WhatsApp and call buttons appear. Conversations live in the visitor's own encrypted cookie (`Chats.php`). Demo donors have no phone numbers, because an invented one could belong to somebody.
- **Dashboard.** Shortages by region and blood group, donors finishing their rest in each of the next 12 weeks, and open requests.
- **Donor card.** Requests nearby you can help, offers, a rest timer, a calendar reminder for the day you can give again, pause and delete.
- **JSON API** at `/developers`: donors, compatibility, shortages, hospitals and message reading.
- **Protects donors.** Lists show a first name and an area. A phone number is shared only after the donor agrees. Maps show areas, not people. "Use my location" picks the area on the device; the exact position is never sent to the server.

## How the demo works

Answers from donors are simulated in `app/Support/Dispatch.php`, a pure function of the request and the clock, so there is no background worker and the waves take seconds instead of minutes. What a visitor types is kept in their own encrypted cookie for a day (`app/Support/Visitor.php`) and is never shown to anyone else.

Before real use it would need: phone verification for donors, real notifications (SMS or WhatsApp) in place of the simulated answers, and a permanent database.

## Rules used

| Rule | Value | Source |
| --- | --- | --- |
| Rest between whole-blood donations | 12 weeks | [Punjab Blood Transfusion Authority](https://pbta.punjab.gov.pk/node/33) |
| Age and weight | 18 to 65, at least 50 kg | [WHO](https://www.who.int/campaigns/world-blood-donor-day/who-can-give-blood) |

The blood bank always makes the final decision and cross-matches before a transfusion.

## Stack

Laravel 13, PHP 8.3, SQLite, Blade, Tailwind CSS 4, vanilla JavaScript, MapLibre, PHPUnit

## Run it locally

```bash
composer install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
npm install && npm run build
php artisan serve
```

Tests: `php artisan test`. 40 tests: when a number is shared, the full compatibility table, rest periods, match order, when the search widens and stops, real-life messages, shortage levels, the API, and that one visitor cannot open another's request.

Area positions and hospital names © OpenStreetMap contributors (ODbL). Map by OpenFreeMap and OpenMapTiles. Font: Archivo (OFL).

Built by [Zohaib Mustafa](https://portfolio-lilac-ten-70.vercel.app).
