# Backend (Nette, PHP 8.3)

## Konvence

- Každý soubor `declare(strict_types=1);`, typy u parametrů i návratových hodnot. Odsazení tabulátory.
- Vrstvy jako u zakázek: presenter v `app/Api/` jen přečte požadavek a pošle odpověď. Logika je ve službě a databáze v repository v `app/Model/<Modul>/`. Presenter nesahá na `Explorer` přímo.
- Nový endpoint = routa v `app/Core/RouterFactory.php` (`ApiRoute` s mapou HTTP metoda → akce) + `action<Nazev>()` v presenteru.
- Nová služba se musí zapsat do `config/services.neon`, jinak ji DI nezná.
- Validace ručně ve validátoru (vzor `OrderValidator`), vrací pole `pole => česká hláška`. Ne `nette/schema`.
- API je camelCase, DB snake_case. Převod v mapperu (vzor `OrderMapper`).
- Odpovědi: seznam `{items, total, page, perPage, pages}`, vytvoření `201` s celým objektem (`sendCreated()`), chyby přes `sendError()` ve tvaru `{message, errors}`: 422 validace, 404 neexistuje, 403 nesmí (403 zatím v projektu nikde není, použij `IResponse::S403_Forbidden`).

## E-maily

Přes `App\Model\Mail\MailSender::send($to, 'sablona', $params)` a šablonu v `templates/mail/*.latte`. Žádný jiný mailer.

## Záludnosti

- `ClientsPresenter` vrací jiný formát (`{data}`, snake_case, `{error}` + 400) a frontend klientů s ním počítá. Formát neměň bez úpravy frontendu.
- `www/legacy/` je mimo Nette i PHPStan. Nesahej na něj bez zadání.

## Testy

Nette Tester v `tests/<Modul>/*Test.phpt`. Jeden test: `docker compose exec backend vendor/bin/tester tests/Orders/OrderValidatorTest.phpt`.
