<?php
// Database connection and initialization using SQLite

declare(strict_types=1);

const TICK_DB_PATH = __DIR__ . '/../data/database.sqlite';

function tick_get_db(): PDO {
	static $pdo = null;
	if ($pdo !== null) {
		return $pdo;
	}

	$dir = dirname(TICK_DB_PATH);
	if (!is_dir($dir)) {
		mkdir($dir, 0777, true);
	}

	$pdo = new PDO('sqlite:' . TICK_DB_PATH, null, null, [
		PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
		PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
	]);

	// Enforce foreign keys
	$pdo->exec('PRAGMA foreign_keys = ON;');

	// Initialize schema if first run
	tick_initialize_schema($pdo);

	return $pdo;
}

function tick_initialize_schema(PDO $pdo): void {
	$pdo->exec(
		'CREATE TABLE IF NOT EXISTS users (
			id INTEGER PRIMARY KEY AUTOINCREMENT,
			name TEXT NOT NULL,
			email TEXT NOT NULL UNIQUE,
			password_hash TEXT NOT NULL,
			role TEXT NOT NULL DEFAULT "employee",
			created_at TEXT NOT NULL DEFAULT (strftime("%Y-%m-%dT%H:%M:%SZ", "now"))
		);'
	);

	$pdo->exec(
		'CREATE TABLE IF NOT EXISTS time_entries (
			id INTEGER PRIMARY KEY AUTOINCREMENT,
			user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
			clock_in TEXT NOT NULL,
			clock_out TEXT,
			notes TEXT,
			created_at TEXT NOT NULL DEFAULT (strftime("%Y-%m-%dT%H:%M:%SZ", "now"))
		);'
	);

	$pdo->exec(
		'CREATE TABLE IF NOT EXISTS auth_tokens (
			id INTEGER PRIMARY KEY AUTOINCREMENT,
			user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
			token TEXT NOT NULL UNIQUE,
			expires_at TEXT NOT NULL,
			created_at TEXT NOT NULL DEFAULT (strftime("%Y-%m-%dT%H:%M:%SZ", "now"))
		);'
	);

	// Seed default admin if none exists
	$stmt = $pdo->query('SELECT COUNT(*) as c FROM users WHERE role = "admin"');
	$row = $stmt->fetch();
	if (!$row || (int)$row['c'] === 0) {
		$defaultPassword = password_hash('admin123', PASSWORD_DEFAULT);
		$insert = $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (:name, :email, :password_hash, :role)');
		$insert->execute([
			':name' => 'Administrator',
			':email' => 'admin@tick.local',
			':password_hash' => $defaultPassword,
			':role' => 'admin',
		]);
	}
}

function tick_iso_now_utc(): string {
	$dt = new DateTime('now', new DateTimeZone('UTC'));
	return $dt->format('Y-m-d\TH:i:s\Z');
}

function tick_parse_iso_or_null(?string $value): ?DateTimeImmutable {
	if ($value === null || $value === '') {
		return null;
	}
	try {
		return new DateTimeImmutable($value);
	} catch (Throwable $e) {
		return null;
	}
}
