# Plán: hromadná změna stavu zakázek

## Kontext

Projektoví manažeři dnes mění stav každé zakázky zvlášť přes editační formulář. Přidáme endpoint `POST /api/orders/bulk-status`, který mění stav všech vybraných zakázek, nebo žádné. V seznamu zakázek přibude výběr zakázek a panel pro hromadnou změnu.

Rozhodnutí z upřesnění:

- **E-maily o zrušení** se pošlou až po commitu. Když se některý e-mail nepodaří odeslat, chyba se zaloguje, odesílání pokračuje a API vrátí `200`, protože data už jsou změněná.
- **Efekty změny stavu** převezmeme beze změny ze stávajících hooků (`OrderStatusHooks`): `done` nastaví `completed_at`, `in_progress` ho vymaže, `new` a `cancelled` na něj nesahají.
- **Testy na backendu** jsou unit testy čisté logiky, testovací DB nezavádíme. Atomicitu, hooky a e-maily ověříme ručně (viz Známé mezery).
- **Potvrzení** zajistí vlastní sdílená komponenta s nativním `<dialog>`.

## Backend (Nette 3, `backend/`)

1. **Route:** v [RouterFactory.php](../../backend/app/Core/RouterFactory.php) přidat `new ApiRoute('api/orders/bulk-status', 'Orders', ['POST' => 'bulkStatus'])`. Pořadí nehraje roli, protože maska `<id \d+>` na `bulk-status` nesedí.

2. **Validace:** v [OrderValidator.php](../../backend/app/Model/Orders/OrderValidator.php) přidat `validateBulkStatus(array $data): array<string,string>`. Vrací jen klíče, které jsou špatně. Pravidla pro `ids`, kontrolovaná v tomto pořadí:
   - `ids` chybí, není pole, není list (`!array_is_list`, tedy JSON objekt) nebo je prázdné: „Vyberte alespoň jednu zakázku.“
   - víc než 50 položek: „Najednou lze změnit nejvýše 50 zakázek.“
   - položka není `int > 0` (tedy i `"5"`, `5.0`, `0`, `-1`) nebo se opakuje: „Neplatné ID zakázek.“

   Pro `status` se použije stejná kontrola jako ve stávajícím validátoru: `is_string($status) && OrderStatus::tryFrom($status) !== null`. Když neprojde (i když `status` chybí), vrátí se „Neplatný stav zakázky.“

3. **Čistá logika:** nová třída `BulkStatusPlan` v `app/Model/Orders/`.
   - Je to `final` value object se dvěma vlastnostmi, obě `public readonly`:
     - `/** @var list<int> */ array $missingIds`: ID, která v DB nejsou, ve stejném pořadí jako v požadavku
     - `/** @var list<int> */ array $changeIds`: zakázky, které ještě nejsou v cílovém stavu, také v pořadí požadavku
   - Vytváří se statickou metodou `create(list<int> $ids, array<int,string> $currentStatuses, string $target): self`.
   - Nepracuje s DB, aby šla testovat bez databáze.

4. **Repozitář:** v [OrderRepository.php](../../backend/app/Model/Orders/OrderRepository.php) přidat:
   - `lockStatusesByIds(array $ids): array<int,string>`: `SELECT id, status FROM orders WHERE id IN (?) FOR UPDATE` přes `$database->query(...)->fetchPairs('id', 'status')`. Zámek řádků serializuje dvě souběžné hromadné změny stejných zakázek. Druhá změna uvidí už nový stav, takže `changed` sedí a hook ani e-mail se nespustí dvakrát. Ověří se ručně (viz Ověření).
   - `updateStatus(array $ids, string $status): void`: jeden `table('orders')->where('id', $ids)->update(['status' => $status, 'updated_at' => new \DateTimeImmutable])`.
   - `transaction(callable $fn): mixed`, které deleguje na `Explorer::transaction`.

5. **Služba:** v [OrderService.php](../../backend/app/Model/Orders/OrderService.php) přidat `bulkChangeStatus(array $data): int`.
   - Do konstruktoru přibude `Tracy\ILogger`. Přijde z autowiringu stejně jako v `ErrorPresenter`, takže `services.neon` se nemění.
   - Nová konstanta `HOOKS_AFTER_COMMIT` vyjmenuje stavy, jejichž hook má vedlejší efekt mimo DB a musí běžet až po commitu. Dnes je to jen `cancelled` (e-mail). Obě fáze volají stávající `runStatusHook`, takže pro bulk není žádná zvláštní větev a nový hook (např. `onNew`) se automaticky použije i tady.

   Postup:
   1. Zvalidovat vstup. Při chybě vyhodit `ValidationException`.
   2. V `$this->orders->transaction(...)`:
      - `lockStatusesByIds` a pak `BulkStatusPlan::create`.
      - Pokud plán obsahuje `missingIds`, vyhodit `ValidationException(['ids' => 'Zakázky neexistují: 13, 99.'])`. ID jsou v pořadí z požadavku. Výjimka transakci vrátí a nezmění se nic.
      - `updateStatus($plan->changeIds, $target)`.
      - Pokud cíl není v `HOOKS_AFTER_COMMIT`, zavolat `runStatusHook` **pro každé ID z `changeIds`** (ne z celého `ids`). Zakázky, které už v cílovém stavu jsou, tak nedostanou nové `completed_at`. Hooky používají stejný `Explorer`, takže běží uvnitř transakce.
   3. **Po commitu**, pokud cíl je v `HOOKS_AFTER_COMMIT`:
      - zavolat `runStatusHook` pro každé ID z `changeIds`, každé volání v `try/catch (\Throwable)`
      - chybu zalogovat přes `$logger->log($e, ILogger::EXCEPTION)` a pokračovat další zakázkou
      - `OrderStatusHooks` se nemění
   4. Vrátit `count($plan->changeIds)`.

6. **Presenter:** v [OrdersPresenter.php](../../backend/app/Api/OrdersPresenter.php) přidat `actionBulkStatus()`:
   - vstup přes `getJsonBody()`
   - odpověď `sendJson(['changed' => $n])`
   - `catch ValidationException` vrátí `sendError(422, 'Stav zakázek nelze změnit.', $e->errors)`

7. **Testy (Nette Tester):**
   - `tests/Orders/OrderValidatorTest.phpt`, doplnit `validateBulkStatus`:
     - platný vstup a přesně 50 položek (projde)
     - 51 položek
     - prázdné pole
     - `ids` je `null`, řetězec nebo JSON objekt (`['a' => 1]`)
     - ID `0`, `-1`, `"5"`, `5.0` a duplicita
     - neplatný a chybějící `status`
     - chyba jen v jednom klíči (v `errors` je jen ten klíč)
   - Nový `tests/Orders/BulkStatusPlanTest.phpt`:
     - přeskočí zakázky, které už jsou v cílovém stavu
     - chybí jedno ID
     - chybí všechna ID
     - není co měnit (`changeIds` je prázdné)
     - smíšený případ: část ID chybí a část už je v cílovém stavu
     - pořadí `missingIds` i `changeIds` odpovídá požadavku, ne `$currentStatuses`

8. **README:** přidat endpoint do tabulky API.

## Frontend (Angular 22, `frontend/`)

1. **Služba:** v [orders.service.ts](../../frontend/src/app/orders/orders.service.ts) přidat `bulkChangeStatus(ids: number[], status: OrderStatus): Observable<BulkStatusResponse>`. Typ `BulkStatusResponse` přidat do [order.model.ts](../../frontend/src/app/orders/order.model.ts).

2. **Sdílený dialog:** nová komponenta `src/app/shared/confirm-dialog/confirm-dialog.ts` (+ `.html`), standalone, OnPush.
   - Vstupy: `open` (boolean), `message`, `confirmLabel` (výchozí „Potvrdit“).
   - Výstupy: `confirmed`, `cancelled`.
   - Nativní `<dialog>` otevírá a zavírá `effect` podle `open`, přes `showModal()`/`close()`. Událost `cancel` (Esc) vyšle `cancelled`.
   - Tlačítka „Zrušit“ a potvrzovací tlačítko (`.btn.primary`).

3. **Seznam zakázek:** změny v [order-list.ts](../../frontend/src/app/orders/order-list/order-list.ts) a [order-list.html](../../frontend/src/app/orders/order-list/order-list.html). Change detection se nemění (OnPush mimo rozsah).
   - **Výběr:**
     - Signál `selectedIds = signal<ReadonlySet<number>>(new Set())`.
     - Odvozené hodnoty:
       - `selectedCount`
       - `allOnPageSelected = orders().length > 0 && orders().every(o => selectedIds().has(o.id))`. Prázdná stránka tak není „vybraná“.
       - `someSelected` (vybraná jen část), který nastavuje `indeterminate` u zaškrtávátka v hlavičce
     - Na prázdné stránce je zaškrtávátko v hlavičce `disabled`.
     - Metody `toggle(id)` a `toggleAll()`.
   - **Stav panelu:** signály `targetStatus` (`OrderStatus | null`), `saving` a `confirmOpen`.
   - **Hlášky:** signály `notice` (úspěch) a `bulkError` (chyba). Obě se mažou jen v akcích uživatele, nikdy v `tap` při načítání:
     - při otevření potvrzení (nová akce)
     - při změně výběru (`toggle`/`toggleAll`)
     - v `navigate()`, tedy při změně stránky, použití filtru a resetu filtru, a v `changePerPage()`

     Hláška o úspěchu proto přežije nové načtení, které spustila sama hromadná změna, bez dalšího příznaku.
   - **Zrušení výběru:** v existujícím `tap` (`toObservable(filter)`) volat `selectedIds.set(new Set())`. Výběr se tak zruší při změně stránky, filtru i perPage a po novém načtení.
   - **Nové načtení:** `filter.update(f => ({ ...f }))`.
   - **Tabulka:**
     - Nový první sloupec se zaškrtávátky. V hlavičce `aria-label` „Vybrat vše na stránce“, u řádků „Vybrat zakázku {číslo}“.
     - Prázdný řádek: `colspan` 7 → 8.
   - **Panel** (`@if (selectedCount() > 0)`):
     - text „Vybráno: N“
     - `<select>` nad `ORDER_STATUSES` s popisky ze `STATUS_LABELS` a placeholderem „Vyberte stav“
     - tlačítko „Změnit stav“, neaktivní bez `targetStatus` nebo když `saving`
   - **Potvrzení:** text se skládá z popisku vybraného stavu, `Změnit stav vybraných zakázek (${selectedCount()}) na „${STATUS_LABELS[targetStatus()]}“?`. `confirmLabel` je „Změnit stav“.
   - **Úspěch:**
     - `saving` → `false`
     - `notice` = „Stav změněn. Počet změněných zakázek: X.“
     - výběr se zruší a seznam se znovu načte
   - **Chyba:**
     - `saving` → `false`
     - výběr zůstane
     - `bulkError` z `readApiError(e)` ([api-error.ts](../../frontend/src/app/core/api-error.ts)): `errors.ids ?? errors.status ?? message`

4. **Styly:** v [styles.css](../../frontend/src/styles.css) přidat `.success` (vedle `.error`), `.bulk-bar` a styl pro `dialog`.

5. **Testy (Vitest):**
   - `orders.service.spec.ts`: `bulkChangeStatus` pošle POST na `/api/orders/bulk-status` se správným tělem.
   - Nový `shared/confirm-dialog/confirm-dialog.spec.ts`: potvrzení, zrušení tlačítkem a Esc. V jsdom je potřeba stub `HTMLDialogElement.prototype.showModal/close`.
   - Nový `orders/order-list/order-list.spec.ts` s mocky `OrdersService`, `ClientsService`, `AuthService` a `provideRouter([])`:
     - výběr jedné zakázky; výběr všech zakázek a jeho zrušení přes hlavičku
     - `indeterminate` v hlavičce při částečném výběru; prázdná stránka má hlavičku nezaškrtnutou a `disabled`
     - panel „Vybráno: N“; tlačítko „Změnit stav“ je `disabled`, dokud není zvolený `targetStatus`
     - text potvrzení s popiskem vybraného stavu (např. „Zrušená“)
     - zrušení dialogu volání neprovede
     - po potvrzení se zavolá `bulkChangeStatus`, zobrazí se úspěšná hláška, výběr se zruší a `list` se zavolá znovu
     - při 422 se zobrazí hláška z API, výběr zůstane a `saving` je zpět `false` (tlačítko je znovu aktivní)
     - nová akce smaže předchozí hlášku
     - po změně stránky i po použití filtru se zruší výběr a smažou se hlášky

## Známé mezery

- **Atomicita, hooky a e-maily nemají automatický test.** Týká se to rollbacku při neexistujícím ID, `completed_at`, e-mailů až po commitu a pokračování po selhání e-mailu. `OrderRepository`, `OrderStatusHooks` i `MailSender` jsou `final` a pracují přímo s `Explorer`. Test služby s podvrženými závislostmi by vyžadoval nová rozhraní nebo testovací DB, což je mimo rozsah. Pokrývá to ruční ověření níže.
- **Selhání e-mailu se liší od editace zakázky. Je to záměr.** `OrderService::update()` volá `onCancelled` synchronně, takže když e-mail selže, vrátí **500**, i když data už jsou změněná. Hromadná změna vrátí **200** a chybu jen zaloguje. Důvod: u hromadné akce nechceme, aby jeden nedoručený e-mail zablokoval zbytek a nahlásil chybu, když změna proběhla. Sjednocení obou cest je samostatná úloha.
- **Zastaralý seznam:** když mezitím někdo zakázku smaže, uživatel dostane 422 s „Zakázky neexistují: …“ a výběr zůstane. Seznam je potřeba znovu načíst ručně (změnou stránky nebo filtru, nebo F5). Automatické načtení po 422 neděláme, protože by zrušilo výběr i hlášku.
- **Neplatný JSON vrátí 400, ne 422.** Jde o stávající chování `BasePresenter::getJsonBody()`, které platí i pro tělo se skalární hodnotou. Kontrakt popisuje jen 422 pro platný JSON s neplatnými hodnotami.
- **Vlastní `<dialog>` je nad rámec požadavku.** Je to vědomé rozhodnutí z upřesnění. `window.confirm()` by bylo zhruba třetinou práce, pokud by bylo třeba rozsah zmenšit.
- **`STATUS_LABELS` jsou zduplikované** v `order-list`, `order-form` a `order-detail`. Tady to nevadí, protože panel je ve stejné komponentě jako `STATUS_LABELS`. Sjednocení je samostatný úklid.

## Ověření

1. `docker compose exec backend composer test` a `composer phpstan`.
2. `docker compose exec frontend npm test`, `npm run lint` a `npm run format:check`.
3. Ruční kontrola API (curl s Bearer tokenem):
   - Platná změna vrátí `{changed: N}`. Druhé stejné volání vrátí `changed: 0`.
   - Neexistující ID vrátí 422 s `errors.ids` a v tabulce `orders` se nezmění nic.
   - Změna na `cancelled` s jedním neexistujícím ID vrátí 422, v DB se nic nezmění a **v Mailpitu nepřibude žádný e-mail**.
   - Prázdné `ids`, 51 položek, JSON objekt v `ids` nebo špatný stav vrátí 422 jen se správnými klíči v `errors`.
   - Změna na `done` nastaví `completed_at`. Změna na `in_progress` ho **vymaže**.
   - Změna na `cancelled` pošle e-mail do Mailpitu (<http://localhost:8025>), ale jen zakázkám s přiřazenou osobou.
   - Selhání e-mailu: zastavit kontejner `mailpit`, změnit stav na `cancelled` a ověřit, že API vrátí 200, data jsou změněná a chyba je v `backend/log/exception.log`.
   - Souběh: spustit dvě souběžná volání curl (`&`) se stejnými `ids` na `cancelled`. Součet `changed` musí být N (jedno volání vrátí N, druhé 0) a v Mailpitu musí přibýt právě N e-mailů.
   - Neplatný JSON v těle vrátí 400, jde o stávající chování.
4. V aplikaci projít:
   - výběr a výběr všech
   - potvrzení a zrušení dialogu
   - hlášku o úspěchu a nové načtení seznamu
   - chybový stav (výběr zůstane)
   - zrušení výběru a hlášek po změně stránky a filtru
