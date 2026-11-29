<?php
// tisk faktury, otevira se v novem okne: invoice.php?id=...&token=...

include 'inc/db.php';
include 'inc/functions.php';

date_default_timezone_set('Europe/Prague');
check_login();

$id = intval($_GET['id']);
$result = mysqli_query($conn, "SELECT i.*, c.name, c.ico, c.address, c.email, o.number AS order_number, o.title AS order_title
	FROM invoices i
	LEFT JOIN clients c ON c.id = i.client_id
	LEFT JOIN orders o ON o.id = i.order_id
	WHERE i.id = $id");
$inv = mysqli_fetch_assoc($result);

if (!$inv) {
	header('HTTP/1.1 404 Not Found');
	echo 'Faktura neexistuje';
	exit;
}

$base = round($inv['amount'] / 1.21, 2);
$vat = $inv['amount'] - $base;
?>
<!DOCTYPE html>
<html lang="cs">
<head>
<meta charset="utf-8">
<title>Faktura <?php echo $inv['number']; ?></title>
<style>
body { font-family: Arial, sans-serif; font-size: 14px; margin: 40px; }
table { border-collapse: collapse; }
td, th { padding: 4px 12px 4px 0; text-align: left; }
.amount { text-align: right; }
.total { font-weight: bold; border-top: 1px solid #000; }
</style>
</head>
<body onload="window.print()">
<h1>Faktura č. <?php echo $inv['number']; ?></h1>

<table>
<tr><td><b>Dodavatel:</b></td><td>McRAI s.r.o.</td></tr>
<tr><td><b>Odběratel:</b></td><td><?php echo $inv['name']; ?></td></tr>
<?php if ($inv['ico']) { ?><tr><td><b>IČO:</b></td><td><?php echo $inv['ico']; ?></td></tr><?php } ?>
<tr><td><b>Adresa:</b></td><td><?php echo $inv['address']; ?></td></tr>
<tr><td><b>Zakázka:</b></td><td><?php echo $inv['order_number'] . ' ' . $inv['order_title']; ?></td></tr>
<tr><td><b>Vystaveno:</b></td><td><?php echo format_date($inv['issued_on']); ?></td></tr>
<tr><td><b>Splatnost:</b></td><td><?php echo format_date($inv['due_on']); ?></td></tr>
</table>

<br>

<table>
<tr><th>Položka</th><th class="amount">Částka</th></tr>
<tr><td>Základ daně</td><td class="amount"><?php echo format_amount($base); ?></td></tr>
<tr><td>DPH 21 %</td><td class="amount"><?php echo format_amount($vat); ?></td></tr>
<tr class="total"><td>Celkem k úhradě</td><td class="amount"><?php echo format_amount($inv['amount']); ?></td></tr>
</table>

<?php if ($inv['note']) { ?><p>Poznámka: <?php echo $inv['note']; ?></p><?php } ?>
<?php if ($inv['paid']) { ?><p><b>Zaplaceno</b></p><?php } ?>
</body>
</html>
