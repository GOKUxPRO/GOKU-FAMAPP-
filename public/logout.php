<?php
require_once __DIR__ . '/../src/auth.php';

start_session();
$_SESSION = [];
session_destroy();

header('Content-Type: application/json');
echo json_encode(['ok' => true]);
