<?php
if (PHP_SAPI !== 'cli') {
	exit("Jalankan skrip ini melalui CLI.\n");
}

$host = getenv('KONFERNU_DB_HOST') ?: '127.0.0.1';
$user = getenv('KONFERNU_DB_USER') ?: 'anas';
$password = getenv('KONFERNU_DB_PASSWORD') ?: 'lalisandine';
$database = getenv('KONFERNU_DB_NAME') ?: 'konfernu';
$email = strtolower(trim($argv[1] ?? ''));
$name = trim($argv[2] ?? '');

if ($email === '' || $name === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
	exit("Penggunaan: php bin/create-admin.php email nama\n");
}
if ($database === '' || $user === '') {
	exit("Atur KONFERNU_DB_NAME dan KONFERNU_DB_USER terlebih dahulu.\n");
}

fwrite(STDOUT, "Kata sandi admin: ");
$hidden = shell_exec('stty -echo 2>/dev/null');
$plain = trim((string) fgets(STDIN));
if ($hidden !== NULL) {
	shell_exec('stty echo 2>/dev/null');
	fwrite(STDOUT, "\n");
}
if (strlen($plain) < 12) {
	exit("Kata sandi harus memiliki minimal 12 karakter.\n");
}

$mysqli = new mysqli($host, $user, $password, $database);
if ($mysqli->connect_error) {
	exit("Koneksi database gagal. Periksa konfigurasi lingkungan.\n");
}
$hash = password_hash($plain, PASSWORD_DEFAULT);
$stmt = $mysqli->prepare('INSERT INTO users (name, email, password_hash, role, is_active, created_at) VALUES (?, ?, ?, ?, 1, UTC_TIMESTAMP())');
$role = 'admin';
$stmt->bind_param('ssss', $name, $email, $hash, $role);
if ( ! $stmt->execute()) {
	exit("Admin tidak dapat dibuat. Pastikan migrasi sudah dijalankan dan email belum terpakai.\n");
}
fwrite(STDOUT, "Admin berhasil dibuat.\n");
