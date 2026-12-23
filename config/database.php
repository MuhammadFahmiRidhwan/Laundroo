<?php
// Koneksi database (MySQLi procedural) + function kecil untuk query dengan prepared statement.
// Di semua file lain cukup panggil db_all(), db_one(), db_execute() — tidak perlu menulis ulang prepare/bind.

// Error MySQLi dilempar sebagai exception (mysqli_sql_exception) supaya bisa ditangkap dengan try/catch.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $db = config('db');
    $conn = mysqli_connect($db['host'], $db['user'], $db['pass'], $db['name']);
    mysqli_set_charset($conn, 'utf8mb4');
} catch (mysqli_sql_exception $e) {
    error_log('Koneksi database gagal: ' . $e->getMessage());   // detail hanya di log, tidak ditampilkan
    http_response_code(500);
    exit('Koneksi database gagal. Periksa pengaturan di config/secret.php.');
}

/** Jalankan query berparameter. Tipe parameter ditentukan otomatis (int / float / string). Mengembalikan statement. */
function db_run(string $sql, array $params = []): mysqli_stmt
{
    global $conn;
    $stmt = mysqli_prepare($conn, $sql);
    if ($params) {
        $types = '';
        foreach ($params as $p) {
            $types .= is_int($p) ? 'i' : (is_float($p) ? 'd' : 's');
        }
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    return $stmt;
}

/** SELECT banyak baris -> array of array */
function db_all(string $sql, array $params = []): array
{
    $stmt = db_run($sql, $params);
    $result = mysqli_stmt_get_result($stmt);
    $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
    return $rows;
}

/** SELECT satu baris -> array, atau null kalau tidak ada */
function db_one(string $sql, array $params = []): ?array
{
    return db_all($sql, $params)[0] ?? null;
}

/** INSERT / UPDATE / DELETE -> jumlah baris yang terpengaruh */
function db_execute(string $sql, array $params = []): int
{
    $stmt = db_run($sql, $params);
    $n = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);
    return $n;
}

/** ID hasil INSERT terakhir */
function db_insert_id(): int
{
    global $conn;
    return (int) mysqli_insert_id($conn);
}

function db_begin(): void { global $conn; mysqli_begin_transaction($conn); }
function db_commit(): void { global $conn; mysqli_commit($conn); }
function db_rollback(): void { global $conn; mysqli_rollback($conn); }
