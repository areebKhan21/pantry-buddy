<?php

$username = getenv('DB_USER');
$password = getenv('DB_PASS');
$host = getenv('DB_HOST');
$dbname = getenv('DB_NAME');
$dsn = "mysql:unix_socket=/cloudsql/$host;dbname=$dbname;";

if (!$host || !$dbname || !$username || $password === false) {
    throw new RuntimeException('Missing database settings.');
}

$db = new PDO($dsn, $username, $password);
