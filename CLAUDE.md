# Evidence zakázek

Cvičná aplikace: evidence zakázek a klientů. Backend Nette 3 / PHP 8.3 (`backend/`), frontend Angular 22 (`frontend/`), MySQL 8.4, e-maily do Mailpitu. Vše běží v Dockeru.

## Příkazy

Všechno přes `docker compose exec`. `vendor/` a `node_modules/` jsou v Docker volumes, lokální `composer` a `npm` nefungují.

```bash
docker compose up                                  # app :4200, API :8080/api, Mailpit :8025
docker compose down -v && docker compose up        # čistý start (smaže data, nutné po změně schématu)
docker compose exec backend composer test          # testy backendu (Nette Tester)
docker compose exec backend composer phpstan       # statická analýza
docker compose exec frontend npm test              # testy frontendu (Vitest)
docker compose exec frontend npm run lint
docker compose exec frontend npm run format:check  # `npm run format` opraví
```

Přihlášení do aplikace i API: `jana.novakova@mcrai.example` / `heslo123` (příklad volání API v `README.md`).

## Hotovo znamená

- Projdou testy a kontroly té části, které se změna týká (příkazy výše). Spusť je sám, než ohlásíš hotovo.
- Nová logika má test. Backend: `backend/tests/`, frontend: `*.spec.ts` vedle souboru.
- Změna API = změna na backendu i frontendu ve stejné větvi.

## Vzor a starý kód

Nový kód piš podle modulu **zakázek** (`backend/app/Model/Orders/`, `frontend/src/app/orders/`). Klienti, faktury (`invoices/`, `www/legacy/`) a `shared/legacy-format.ts` jsou psané postaru. Nenapodobuj je a bez zadání je neuklízej.

## Jazyk

- Kód je anglicky: názvy tříd, proměnných, souborů, rout, tabulek, sloupců, klíčů v JSON.
- Česky jsou jen texty pro uživatele: UI, chybové hlášky API, e-maily. A hodnoty v databázi.

## Záludnosti

- Schéma DB je jen v `database/init/*.sql`, migrace nejsou. Spouští se jen při prvním startu prázdné DB.
- Termíny v seedu se počítají od data vytvoření DB. Po pár dnech je potřeba čistý start.

## Repozitář

- Do `main` se nepushuje. Větve `jmeno/lekce-XX-popis`, změny přes pull request.
- Repo je veřejné: žádné tajné údaje ani firemní kód.
