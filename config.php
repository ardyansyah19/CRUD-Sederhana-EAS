<?php
/**
 * config.php
 * Konfigurasi dasar aplikasi: path file JSON yang berfungsi sebagai "database".
 */

// Path absolut menuju folder data
define('DATA_DIR', __DIR__ . '/../data');

// Path menuju file JSON employee
define('EMPLOYEE_DB', DATA_DIR . '/employees.json');

// Kolom yang diizinkan untuk pencarian & sorting (whitelist demi keamanan)
define('ALLOWED_COLUMNS', ['id', 'name', 'lastName', 'email', 'officeCode', 'jobTitle']);

// Set header agar tidak ada cache saat mengambil data lewat AJAX
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
}
