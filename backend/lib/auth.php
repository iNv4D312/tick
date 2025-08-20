<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

function tick_random_token(int $bytes = 32): string {
	return bin2hex(random_bytes($bytes));
}

function tick_issue_token(int $userId, ?int $ttlSeconds = null): array {
	$pdo = tick_get_db();
	$token = tick_random_token();
	$expires = (new DateTimeImmutable('now', new DateTimeZone('UTC')))
		->modify('+' . (($ttlSeconds ?? 60 * 60 * 24 * 7)) . ' seconds')
		->format('Y-m-d\TH:i:s\Z');
	$stmt = $pdo->prepare('INSERT INTO auth_tokens (user_id, token, expires_at) VALUES (:uid, :token, :exp)');
	$stmt->execute([':uid' => $userId, ':token' => $token, ':exp' => $expires]);
	return ['token' => $token, 'expires_at' => $expires];
}

function tick_get_bearer_token(): ?string {
	$headers = function_exists('getallheaders') ? getallheaders() : [];
	$auth = $headers['Authorization'] ?? $headers['authorization'] ?? null;
	if (is_string($auth) && stripos($auth, 'Bearer ') === 0) {
		return substr($auth, 7);
	}
	if (isset($_GET['token']) && is_string($_GET['token'])) {
		return $_GET['token'];
	}
	return null;
}

function tick_find_user_by_token(string $token): ?array {
	$pdo = tick_get_db();
	$stmt = $pdo->prepare('SELECT u.* , t.id as token_id, t.expires_at FROM auth_tokens t JOIN users u ON u.id = t.user_id WHERE t.token = :t LIMIT 1');
	$stmt->execute([':t' => $token]);
	$row = $stmt->fetch();
	if (!$row) {
		return null;
	}
	if (new DateTimeImmutable($row['expires_at']) < new DateTimeImmutable('now', new DateTimeZone('UTC'))) {
		$del = $pdo->prepare('DELETE FROM auth_tokens WHERE id = :id');
		$del->execute([':id' => $row['token_id']]);
		return null;
	}
	return $row;
}

function tick_require_auth(): array {
	$token = tick_get_bearer_token();
	if (!$token) {
		tick_json([ 'error' => 'Missing token' ], 401);
	}
	$user = tick_find_user_by_token($token);
	if (!$user) {
		tick_json([ 'error' => 'Invalid or expired token' ], 401);
	}
	return [ $user, $token ];
}

function tick_revoke_token(string $token): void {
	$pdo = tick_get_db();
	$stmt = $pdo->prepare('DELETE FROM auth_tokens WHERE token = :t');
	$stmt->execute([':t' => $token]);
}

function tick_json($data, int $status = 200): void {
	http_response_code($status);
	header('Content-Type: application/json');
	echo json_encode($data, JSON_UNESCAPED_SLASHES);
	exit;
}
