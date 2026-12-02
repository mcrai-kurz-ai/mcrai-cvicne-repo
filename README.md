# mcrai-cvicne-repo – Evidence zakázek

Cvičná aplikace pro kurz *Programování s AI agenty*. Malý systém pro evidenci zakázek a klientů: PHP API v Nette, frontend v Angularu, databáze MySQL. Vše běží v Dockeru.

## Spuštění

Potřebujete Docker (Docker Desktop nebo Docker Engine s Compose v2).

```bash
docker compose up
```

První start trvá pár minut (stahují se image a instalují závislosti). Pak je k dispozici:

| Služba | Adresa |
|---|---|
| Aplikace (Angular) | http://localhost:4200 |
| API (Nette) | http://localhost:8080/api |
| Mailpit (odchozí e-maily) | http://localhost:8025 |
| MySQL | `localhost:3307`, databáze `mcrai`, uživatel `app` / heslo `app` |

Přihlášení do aplikace (všichni mají heslo `heslo123`):

| E-mail | Role |
|---|---|
| `admin@mcrai.example` | admin |
| `jana.novakova@mcrai.example` | user |
| `petr.svoboda@mcrai.example` | user |
| `eva.kralova@mcrai.example` | user |

Pro nástroje, které mají do databáze jen nahlížet, je připravený uživatel `readonly` / heslo `readonly` (jen `SELECT`).

Porty jdou změnit v souboru `.env` vedle `docker-compose.yml` (proměnné `FRONTEND_PORT`, `BACKEND_PORT`, `DB_PORT`, `MAILPIT_PORT`). Soubor `.env` se necommituje.

### Čistý start

Databáze se naplní testovacími daty při prvním startu. Termíny zakázek se počítají od data, kdy databáze vznikla. Návrat do výchozího stavu:

```bash
docker compose down -v
docker compose up
```

## Testy a kontroly

Spouštějte je v běžících kontejnerech:

```bash
# Backend (PHP)
docker compose exec backend composer test       # unit testy (Nette Tester)
docker compose exec backend composer phpstan    # statická analýza (PHPStan)

# Frontend (TypeScript)
docker compose exec frontend npm test           # unit testy (Vitest)
docker compose exec frontend npm run lint       # ESLint
docker compose exec frontend npm run format:check   # Prettier
```

Jednotlivý test backendu: `docker compose exec backend vendor/bin/tester tests/Orders/OrderValidatorTest.phpt`.

## Struktura

```
backend/                 PHP API (Nette 3, PHP 8.3)
  app/Api/               presentery API (jeden presenter = jeden zdroj)
  app/Core/              routování
  app/Model/             doménová logika (zakázky, přihlášení, e-maily…)
  bin/                   skripty pro příkazovou řádku
  config/                konfigurace Nette (*.neon)
  templates/mail/        šablony e-mailů (Latte)
  tests/                 testy (Nette Tester)
  www/                   veřejná složka webserveru, index.php
  www/legacy/            modul faktur ze starší verze systému
frontend/                Angular 22
  src/app/core/          přihlášení, interceptor, guard
  src/app/orders/        zakázky: seznam, detail, formulář
  src/app/clients/       klienti
  src/app/invoices/      faktury
  src/app/shared/        sdílené komponenty a pomocné funkce
database/init/           schéma a testovací data (spouští se při prvním startu DB)
docker-compose.yml
```

## API

Všechna volání kromě přihlášení vyžadují hlavičku `Authorization: Bearer <token>`.

| Metoda | Cesta | Popis |
|---|---|---|
| POST | `/api/auth/login` | přihlášení (`email`, `password`), vrací token |
| POST | `/api/auth/logout` | odhlášení |
| GET | `/api/me` | přihlášený uživatel |
| GET | `/api/dashboard` | souhrnná čísla pro úvodní stránku |
| GET | `/api/users` | uživatelé (pro výběr odpovědné osoby) |
| GET | `/api/orders` | seznam zakázek (`page`, `perPage`, `q`, `clientId`, `assignedTo`) |
| POST | `/api/orders` | nová zakázka |
| POST | `/api/orders/bulk-status` | hromadná změna stavu (`ids` max. 50, `status`), vrací `{changed}`; vše, nebo nic |
| GET | `/api/orders/{id}` | detail zakázky |
| PUT | `/api/orders/{id}` | úprava zakázky (posílají se jen měněná pole) |
| GET | `/api/orders/{id}/notes` | poznámky k zakázce |
| POST | `/api/orders/{id}/notes` | nová poznámka |
| GET | `/api/clients` | seznam klientů (`q`, `page`, `sort`, `dir`) |
| POST | `/api/clients` | nový klient |
| GET | `/api/clients/{id}` | detail klienta |
| PUT | `/api/clients/{id}` | úprava klienta |
| GET | `/legacy/invoices.php` | seznam faktur (`client`, `paid`) |
| GET | `/legacy/invoice.php?id=…` | tisk faktury |

Příklad:

```bash
curl -X POST http://localhost:8080/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email":"jana.novakova@mcrai.example","password":"heslo123"}'
```

## Plánované úlohy

Upozornění na zakázky po termínu se rozesílá skriptem (v provozu jednou denně). E-maily skončí v Mailpitu:

```bash
docker compose exec backend php bin/send-overdue-reminders.php
```

## Poznámky k vývojovému prostředí

- Zdrojové kódy jsou do kontejnerů připojené ze složek `backend/` a `frontend/`, změny se projeví hned.
- `vendor/` (PHP) a `node_modules/` (frontend) jsou kvůli rychlosti v Docker volumes, ne v pracovní složce. Pokud je chcete mít lokálně (napovídání v IDE), spusťte `composer install` v `backend/` a `npm install` ve `frontend/`, nebo je zkopírujte z kontejneru: `docker compose cp backend:/var/www/html/vendor backend/`.
- Nový balíček instalujte v kontejneru: `docker compose exec backend composer require …`, `docker compose exec frontend npm install …`.
- Backend běží v ladicím režimu (`APP_DEBUG=1`), chyby se logují do `backend/log/`.

## Pravidla pro práci v repozitáři

- Do `main` se nepushuje přímo. Každá změna jde přes větev a pull request.
- Větve pojmenovávejte `jmeno/lekce-XX-popis`, např. `novak/lekce-03-filtr`.
- Výchozí stav pro každou lekci je označený tagem `lekce-XX-start`. Pokud jste lekci vynechali, začněte z něj: `git checkout -b muj-start lekce-XX-start`.
- Do tohoto repozitáře nepatří firemní kód ani tajné údaje. Repozitář je veřejný.
