<?php
// seznam faktur (JSON pro frontend)
// parametry: client = ID klienta, paid = 0/1

include 'inc/db.php';
include 'inc/functions.php';

date_default_timezone_set('Europe/Prague');
check_login();

$where = "1=1";
if (isset($_GET['client']) && $_GET['client'] != '') {
	$where .= " AND i.client_id = " . $_GET['client'];
}
if (isset($_GET['paid']) && $_GET['paid'] != '') {
	$where .= " AND i.paid = " . intval($_GET['paid']);
}

$sql = "SELECT i.*, c.name AS client, o.number AS order_number FROM invoices i
	LEFT JOIN clients c ON c.id = i.client_id
	LEFT JOIN orders o ON o.id = i.order_id
	WHERE $where
	ORDER BY i.issued_on DESC";
$result = mysqli_query($conn, $sql);

$invoices = array();
$total = 0;
$unpaid = 0;
while ($row = mysqli_fetch_assoc($result)) {
	$row['amount_text'] = format_amount($row['amount']);
	$row['issued_on_text'] = format_date($row['issued_on']);
	$row['due_on_text'] = format_date($row['due_on']);
	$row['overdue'] = is_overdue($row) ? 1 : 0;
	$total = $total + $row['amount'];
	if (!$row['paid']) {
		$unpaid = $unpaid + $row['amount'];
	}
	$invoices[] = $row;
}

header('Content-Type: application/json; charset=utf-8');
echo json_encode(array(
	'invoices' => $invoices,
	'count' => count($invoices),
	'total' => $total,
	'total_text' => format_amount($total),
	'unpaid_text' => format_amount($unpaid),
));
