SET NAMES utf8mb4;

-- Heslo všech uživatelů: heslo123
INSERT INTO users (id, email, password, name, role, created_at) VALUES
(1, 'admin@mcrai.example', '$2y$10$qP/MPnwIZgpPla1873prEOfWWkHKnbDc21NoRJtVHG1mAxBUFVdLe', 'Správce Systému', 'admin', '2025-01-01 08:00:00'),
(2, 'jana.novakova@mcrai.example', '$2y$10$qP/MPnwIZgpPla1873prEOfWWkHKnbDc21NoRJtVHG1mAxBUFVdLe', 'Jana Nováková', 'user', '2025-01-02 08:00:00'),
(3, 'petr.svoboda@mcrai.example', '$2y$10$qP/MPnwIZgpPla1873prEOfWWkHKnbDc21NoRJtVHG1mAxBUFVdLe', 'Petr Svoboda', 'user', '2025-01-02 08:30:00'),
(4, 'eva.kralova@mcrai.example', '$2y$10$qP/MPnwIZgpPla1873prEOfWWkHKnbDc21NoRJtVHG1mAxBUFVdLe', 'Eva Králová', 'user', '2025-03-15 09:00:00');

INSERT INTO clients (name, ico, email, phone, address, note, created_at) VALUES
('Pekárna U Mlýna s.r.o.', '27410005', 'info@pekarna-mlyn.example', '+420 610 000 000', 'Hlavní 1, Brno', NULL, '2025-01-01 10:00:00'),
('Stavby Horák a syn s.r.o.', '27413730', 'kancelar@stavby-horak.example', '+420 611 137 911', 'Nádražní 18, Praha', 'Faktury posílat jen e-mailem.', '2025-02-04 10:00:00'),
('Zelený Dvůr a.s.', '27417468', 'info@zeleny-dvur.example', NULL, 'Školní 35, Olomouc', NULL, '2025-03-07 10:00:00'),
('Kovovýroba Pešek s.r.o.', '27421198', NULL, '+420 613 411 733', 'Lipová 52, Jihlava', 'Kontakt: <b>pan Pešek</b>, volat dopoledne.', '2025-04-10 10:00:00'),
('Advokátní kancelář Dvořák', '27424928', 'dvorak@ak-dvorak.example', '+420 614 548 644', 'Polní 69, Zlín', NULL, '2025-05-13 10:00:00'),
('Optika Jasný pohled s.r.o.', '27428656', 'obchod@jasny-pohled.example', '+420 615 685 555', 'Zahradní 86, Ostrava', NULL, '2025-06-16 10:00:00'),
('Autoservis Na Kopci s.r.o.', '27432386', 'servis@nakopci.example', NULL, 'Masarykova 103, Plzeň', NULL, '2025-07-19 10:00:00'),
('Moravská vinařství a.s.', NULL, 'info@moravska-vinarstvi.example', '+420 617 959 377', 'Husova 120, Hradec Králové', 'IČO doplnit.', '2025-08-22 10:00:00'),
('Truhlářství Bílek', '27439844', NULL, '+420 618 096 288', 'Hlavní 17, Brno', NULL, '2025-09-25 10:00:00'),
('Lékárna U Zlaté váhy s.r.o.', '27443574', 'lekarna@zlata-vaha.example', '+420 619 233 199', 'Nádražní 34, Praha', NULL, '2025-10-28 10:00:00'),
('Cestovní kancelář Toulka s.r.o.', '27447308', 'info@toulka.example', NULL, 'Školní 51, Olomouc', NULL, '2025-11-03 10:00:00'),
('Tiskárna Písmeno s.r.o.', '27451038', 'tisk@pismeno.example', '+420 621 507 021', 'Lipová 68, Jihlava', NULL, '2025-12-06 10:00:00'),
('Zahradnictví Kvítek', '27454762', 'kvitek@zahradnictvi.example', '+420 622 644 932', 'Polní 85, Zlín', NULL, '2025-01-09 10:00:00'),
('Elektro Volt s.r.o.', '27458491', NULL, '+420 623 781 843', 'Zahradní 102, Ostrava', NULL, '2025-02-12 10:00:00'),
('Hotel Pod Lipou a.s.', '27462226', 'recepce@podlipou.example', NULL, 'Masarykova 119, Plzeň', NULL, '2025-03-15 10:00:00'),
('Účetní služby Marková', '27465951', 'markova@ucetni.example', '+420 625 055 665', 'Husova 16, Hradec Králové', NULL, '2025-04-18 10:00:00'),
('Strojírny Vysočina a.s.', '27469689', 'obchod@strojirny-vysocina.example', '+420 626 192 576', 'Hlavní 33, Brno', 'Rámcová smlouva do 12/2027.', '2025-05-21 10:00:00'),
('Kavárna Mlýnek', '27473414', 'ahoj@kavarna-mlynek.example', '+420 627 329 487', 'Nádražní 50, Praha', NULL, '2025-06-24 10:00:00'),
('Dopravní společnost Rychlík s.r.o.', '27477142', NULL, NULL, 'Školní 67, Olomouc', NULL, '2025-07-27 10:00:00'),
('Klinika Zdravý úsměv s.r.o.', '27480879', 'recepce@zdravy-usmev.example', '+420 629 603 309', 'Lipová 84, Jihlava', NULL, '2025-08-02 10:00:00'),
('Sportovní klub Orel Brno z.s.', '27484602', 'vybor@orel-brno.example', '+420 630 740 220', 'Polní 101, Zlín', NULL, '2025-09-05 10:00:00'),
('Knihkupectví Stránka s.r.o.', '27488331', 'knihy@stranka.example', '+420 631 877 131', 'Zahradní 118, Ostrava', NULL, '2025-10-08 10:00:00'),
('Pivovar Na Rynku s.r.o.', '27492061', 'pivo@narynku.example', NULL, 'Masarykova 15, Plzeň', NULL, '2025-11-11 10:00:00'),
('Realitní kancelář Domov s.r.o.', '27495795', NULL, '+420 633 151 953', 'Husova 32, Hradec Králové', NULL, '2025-12-14 10:00:00');

-- Zakázky: termíny se počítají od data prvního spuštění databáze
INSERT INTO orders (number, title, description, client_id, assigned_user_id, status, price, due_date, created_at, updated_at)
WITH RECURSIVE seq (n) AS (
	SELECT 1
	UNION ALL
	SELECT n + 1 FROM seq WHERE n < 137
)
SELECT
	CONCAT('Z-2026-', LPAD(n, 4, '0')),
	CONCAT(
		ELT(1 + n % 12, 'Redesign webu', 'Správa serverů', 'Grafika letáku', 'Eshop – úpravy košíku', 'Údržba aplikace', 'Školení obsluhy',
			'Migrace e-mailů', 'Rezervační systém', 'Fotografie produktů', 'Analýza procesů', 'Napojení na účetnictví', 'Mobilní verze webu'),
		' – ',
		ELT(1 + (n DIV 12) % 4, 'fáze 1', 'fáze 2', 'doplnění', 'reklamace')
	),
	IF(n % 4 = 0, NULL, CONCAT('Zadání podle schůzky ze dne ', DATE_FORMAT(CURDATE() - INTERVAL (150 - n) DAY, '%e. %c. %Y'), '.')),
	1 + (n * 7) % 24,
	IF(n % 11 = 0, NULL, 2 + (n DIV 2) % 3),
	ELT(1 + (n * 3) % 10, 'new', 'new', 'in_progress', 'in_progress', 'in_progress', 'done', 'done', 'done', 'cancelled', 'in_progress'),
	ROUND(4000 + (n * 7919) % 180000, -2) + IF(n % 7 = 0, 0.5, 0),
	CURDATE() + INTERVAL ((n % 9) - 3) * 7 DAY,
	NOW() - INTERVAL (300 - n * 2) DAY - INTERVAL ((n * 37) % 600) MINUTE,
	IF(n % 3 = 0, NOW() - INTERVAL (n % 20) DAY, NULL)
FROM seq;

UPDATE orders SET completed_at = COALESCE(updated_at, created_at + INTERVAL 30 DAY) WHERE status = 'done';

INSERT INTO order_notes (order_id, user_id, text, created_at) VALUES
(1, 2, 'Klient chce vidět první návrh do pátku.', NOW() - INTERVAL 20 DAY),
(1, 3, 'Návrh odeslán, čekáme na zpětnou vazbu.', NOW() - INTERVAL 18 DAY),
(5, 2, 'Domluvena servisní smlouva na rok.', NOW() - INTERVAL 10 DAY),
(12, 4, 'Pozor, klient mění kontaktní osobu.', NOW() - INTERVAL 5 DAY),
(30, 3, 'Čeká se na podklady od klienta.', NOW() - INTERVAL 3 DAY),
(30, 2, 'Podklady dorazily jen částečně.', NOW() - INTERVAL 1 DAY);

INSERT INTO invoices (number, client_id, order_id, issued_on, due_on, amount, paid, note)
WITH RECURSIVE seq (n) AS (
	SELECT 1
	UNION ALL
	SELECT n + 1 FROM seq WHERE n < 42
)
SELECT
	CONCAT('2026', LPAD(n, 4, '0')),
	o.client_id,
	o.id,
	DATE(o.created_at) + INTERVAL 30 DAY,
	DATE(o.created_at) + INTERVAL 44 DAY,
	o.price,
	IF(n % 5 = 0, 0, 1),
	IF(n % 9 = 0, 'Upomínka odeslána', NULL)
FROM seq
JOIN orders o ON o.id = n * 3;
