<?php
// spolecne funkce modulu faktur

function format_amount($amount)
{
	return number_format($amount, 2, ',', ' ') . ' Kč';
}

function format_date($d)
{
	if (!$d) return '';
	return date('j. n. Y', strtotime($d));
}

function check_login()
{
	global $conn, $user;

	$token = '';
	if (isset($_SERVER['HTTP_AUTHORIZATION']) && substr($_SERVER['HTTP_AUTHORIZATION'], 0, 7) == 'Bearer ') {
		$token = substr($_SERVER['HTTP_AUTHORIZATION'], 7);
	} elseif (isset($_GET['token'])) {
		$token = $_GET['token'];
	}

	$hash = hash('sha256', $token);
	$now = date('Y-m-d H:i:s');
	$result = mysqli_query($conn, "SELECT u.* FROM api_tokens t JOIN users u ON u.id = t.user_id WHERE t.token_hash = '$hash' AND t.expires_at > '$now'");
	$user = mysqli_fetch_assoc($result);

	if (!$user) {
		header('HTTP/1.1 401 Unauthorized');
		header('Content-Type: application/json; charset=utf-8');
		echo json_encode(array('error' => 'Nejste prihlaseni'));
		exit;
	}
}

function is_overdue($invoice)
{
	return !$invoice['paid'] && strtotime($invoice['due_on']) < time();
}
