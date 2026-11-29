<?php
// pripojeni k databazi pro modul faktur

$conn = mysqli_connect('db', 'app', 'app', 'mcrai');
if (!$conn) {
	die('Chyba pripojeni k databazi');
}
mysqli_set_charset($conn, 'utf8mb4');
