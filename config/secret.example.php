<?php
// SALIN file ini menjadi config/secret.php lalu isi. config/secret.php tidak boleh di-commit / dibagikan.
$secret = [
    'db' => ['host' => 'localhost', 'user' => 'root', 'pass' => '', 'name' => 'laundro'],
    'gemini_api_key' => '',   // isi dengan API key Gemini milikmu (atau pakai environment variable GEMINI_API_KEY)
];
