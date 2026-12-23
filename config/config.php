<?php
// Pengaturan umum aplikasi. Data rahasia (password DB, API key) ada di config/secret.php.

/** Ambil pengaturan dari array $config di bawah, contoh: config('base_url') */
function config(string $key, $default = null)
{
    global $config;
    return $config[$key] ?? $default;
}

$config = [
    'app_name'     => 'Laundro',
    'base_url'     => '/laundroo',   // URL yang dibuka di browser (nama folder di htdocs)
    'timezone'     => 'Asia/Jakarta',
    'debug'        => false,        // true = tampilkan error PHP di layar (hanya untuk belajar/pengembangan)
    'gemini_model' => 'gemini-3.5-flash-lite',
    // Ganti dengan data usaha yang sebenarnya (tampil di landing page)
    'contact' => [
        'phone'    => '+62 812-0000-0000',
        'whatsapp' => '6281200000000',   // format internasional tanpa +
        'email'    => 'halo@laundro.test',
        'address'  => 'Jl. Contoh No. 12, Kota Anda',
        'hours'    => 'Setiap hari, 07.00 - 21.00 WIB',
    ],
];

// Muat data rahasia
$secretFile = __DIR__ . '/secret.php';
if (!is_file($secretFile)) {
    http_response_code(500);
    exit('File config/secret.php belum ada. Salin config/secret.example.php menjadi config/secret.php lalu isi.');
}
require $secretFile;   // mengisi variabel $secret

$config['db'] = $secret['db'];
// API key boleh juga dari environment variable GEMINI_API_KEY
$config['gemini_api_key'] = getenv('GEMINI_API_KEY') ?: ($secret['gemini_api_key'] ?? '');

date_default_timezone_set($config['timezone']);
error_reporting(E_ALL);
ini_set('display_errors', $config['debug'] ? '1' : '0');
ini_set('log_errors', '1');
