<?php
// $mysqli = new mysqli("localhost", "root", "", "payroll");

$hash = password_hash('admin', PASSWORD_DEFAULT);

echo $hash;
?>