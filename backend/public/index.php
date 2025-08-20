<?php

declare(strict_types=1);

require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/../lib/auth.php';

// CORS
$origin = $_SERVER['HTTP_ORIGIN'] ?? '*';
header('Access-Control-Allow-Origin: ' . $origin);
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Headers: Authorization, Content-Type');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');

if (strtoupper($_SERVER['REQUEST_METHOD']) === 'OPTIONS') {
	http_response_code(204);
	exit;
}

function tick_read_json(): array {
	$raw = file_get_contents('php://input');
	$decoded = json_decode($raw ?: '[]', true);
	return is_array($decoded) ? $decoded : [];
}

function tick_path(): string {
	$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
	return rtrim($uri, '/');
}

$path = tick_path();
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

if ($path === '' || $path === '/') {
	tick_json([ 'name' => 'Tick API', 'status' => 'ok' ]);
}

// AUTH
if ($method === 'POST' && $path === '/api/auth/login') {
	$data = tick_read_json();
	$email = trim((string)($data['email'] ?? ''));
	$password = (string)($data['password'] ?? '');
	if ($email === '' || $password === '') {
		tick_json([ 'error' => 'Email and password required' ], 400);
	}
	$pdo = tick_get_db();
	$stmt = $pdo->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
	$stmt->execute([':email' => $email]);
	$user = $stmt->fetch();
	if (!$user || !password_verify($password, $user['password_hash'])) {
		tick_json([ 'error' => 'Invalid credentials' ], 401);
	}
	$tok = tick_issue_token((int)$user['id']);
	tick_json([
		'token' => $tok['token'],
		'expires_at' => $tok['expires_at'],
		'user' => [ 'id' => (int)$user['id'], 'name' => $user['name'], 'email' => $user['email'], 'role' => $user['role'] ],
	]);
}

if ($method === 'POST' && $path === '/api/auth/logout') {
	[$user, $token] = tick_require_auth();
	tick_revoke_token($token);
	http_response_code(204);
	echo '';
	exit;
}

if ($method === 'GET' && $path === '/api/me') {
	[$user] = tick_require_auth();
	tick_json([ 'id' => (int)$user['id'], 'name' => $user['name'], 'email' => $user['email'], 'role' => $user['role'] ]);
}

// TIME ENTRIES
if ($method === 'POST' && $path === '/api/time/clock-in') {
	[$user] = tick_require_auth();
	$pdo = tick_get_db();
	$open = $pdo->prepare('SELECT * FROM time_entries WHERE user_id = :u AND clock_out IS NULL ORDER BY id DESC LIMIT 1');
	$open->execute([':u' => (int)$user['id']]);
	if ($open->fetch()) {
		tick_json([ 'error' => 'Already clocked in' ], 400);
	}
	$data = tick_read_json();
	$notes = isset($data['notes']) ? (string)$data['notes'] : null;
	$now = tick_iso_now_utc();
	$ins = $pdo->prepare('INSERT INTO time_entries (user_id, clock_in, notes) VALUES (:u, :cin, :notes)');
	$ins->execute([':u' => (int)$user['id'], ':cin' => $now, ':notes' => $notes]);
	$id = (int)$pdo->lastInsertId();
	tick_json([ 'id' => $id, 'user_id' => (int)$user['id'], 'clock_in' => $now, 'clock_out' => null, 'notes' => $notes ]);
}

if ($method === 'POST' && $path === '/api/time/clock-out') {
	[$user] = tick_require_auth();
	$pdo = tick_get_db();
	$open = $pdo->prepare('SELECT * FROM time_entries WHERE user_id = :u AND clock_out IS NULL ORDER BY id DESC LIMIT 1');
	$open->execute([':u' => (int)$user['id']]);
	$row = $open->fetch();
	if (!$row) {
		tick_json([ 'error' => 'No active clock-in' ], 400);
	}
	$now = tick_iso_now_utc();
	$upd = $pdo->prepare('UPDATE time_entries SET clock_out = :cout WHERE id = :id');
	$upd->execute([':cout' => $now, ':id' => (int)$row['id']]);
	$row['clock_out'] = $now;
	tick_json($row);
}

if ($method === 'GET' && $path === '/api/time') {
	[$user] = tick_require_auth();
	$pdo = tick_get_db();
	$params = [ ':u' => (int)$user['id'] ];
	$where = 'user_id = :u';
	if (!empty($_GET['from'])) {
		$where .= ' AND clock_in >= :from';
		$params[':from'] = (string)$_GET['from'];
	}
	if (!empty($_GET['to'])) {
		$where .= ' AND (clock_out IS NULL OR clock_out <= :to)';
		$params[':to'] = (string)$_GET['to'];
	}
	$sql = 'SELECT * FROM time_entries WHERE ' . $where . ' ORDER BY id DESC';
	$stmt = $pdo->prepare($sql);
	$stmt->execute($params);
	$rows = $stmt->fetchAll();
	tick_json($rows);
}

// 404
http_response_code(404);
header('Content-Type: application/json');
echo json_encode([ 'error' => 'Not found', 'method' => $method, 'path' => $path ]);
