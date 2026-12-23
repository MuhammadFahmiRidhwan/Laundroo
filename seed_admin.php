<?php
// Jalankan sekali dari terminal: php seed_admin.php
if (PHP_SAPI !== 'cli') exit('CLI only');
require __DIR__ . '/config/config.php';
require __DIR__ . '/config/database.php';

$email = 'admin@laundro.test';
$pass  = 'admin123';   // GANTI setelah login pertama
if (db_one('SELECT id FROM admins WHERE email = ?', [$email])) exit("Admin sudah ada.\n");
db_execute('INSERT INTO admins (name, email, password) VALUES (?, ?, ?)',
    ['Admin Laundro', $email, password_hash($pass, PASSWORD_DEFAULT)]);
echo "Admin dibuat: $email / $pass\n";
