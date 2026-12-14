# Frontend (Angular 22)

## Konvence

- Standalone komponenty, `inject()` místo konstruktoru, stav v signálech. Výchozí change detection je OnPush, `ChangeDetectionStrategy` nenastavuj.
- Názvy souborů bez přípony typu: `order-list.ts`, `order-list.html`, třída `OrderList`. Ne `*.component.ts`.
- HTTP jen přes službu v modulu (`orders.service.ts`), ne `HttpClient` v komponentě.
- Žádné `any`. Typy API jsou v `*.model.ts` modulu.
- Chyby z API čti přes `readApiError()` z `core/api-error.ts`.
- Stránkování: komponenta `app-pagination` ze `shared/pagination/`.
- Nová stránka = routa v `app.routes.ts` s českým `title`.

## Záludnosti

- `App`, klienti a faktury mají `ChangeDetectionStrategy.Eager`. Bez toho se klienti a faktury nepřekreslují, proto ho tam neodstraňuj.
- Štítky stavů zakázky jsou zatím zkopírované ve třech komponentách. Nová komponenta je nemá kopírovat znovu.
- `ESLint` má některá pravidla jen jako varování. `npm run lint` musí projít bez nových varování v souborech, na které jsi sáhl.

## Testy

Vitest, `*.spec.ts` vedle testovaného souboru. HTTP mockovat přes `provideHttpClientTesting()` a `HttpTestingController` (vzor `orders.service.spec.ts`).
