<?php
/**
 * functions.php
 * Kumpulan fungsi untuk operasi CRUD (Create, Read, Update, Delete)
 * menggunakan file JSON sebagai media penyimpanan (tanpa MySQL).
 */

require_once __DIR__ . '/config.php';

/**
 * Membaca seluruh data employee dari file JSON.
 * Menggunakan file locking (LOCK_SH) agar aman dibaca saat proses tulis berlangsung.
 */
function readEmployees(): array
{
    if (!file_exists(EMPLOYEE_DB)) {
        file_put_contents(EMPLOYEE_DB, json_encode([]));
    }

    $fp = fopen(EMPLOYEE_DB, 'r');
    if (!$fp) {
        return [];
    }

    flock($fp, LOCK_SH);
    $content = stream_get_contents($fp);
    flock($fp, LOCK_UN);
    fclose($fp);

    $data = json_decode($content, true);
    return is_array($data) ? $data : [];
}

/**
 * Menulis ulang seluruh data employee ke file JSON.
 * Menggunakan file locking (LOCK_EX) agar aman saat ditulis bersamaan.
 */
function writeEmployees(array $data): bool
{
    $fp = fopen(EMPLOYEE_DB, 'c+');
    if (!$fp) {
        return false;
    }

    flock($fp, LOCK_EX);
    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, json_encode(array_values($data), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);

    return true;
}

/**
 * Menghasilkan ID baru secara otomatis (increment dari ID tertinggi).
 */
function generateNewId(array $employees): int
{
    if (empty($employees)) {
        return 1001;
    }
    $ids = array_column($employees, 'id');
    return max($ids) + 1;
}

/**
 * Mengambil satu employee berdasarkan ID.
 */
function getEmployeeById(int $id): ?array
{
    $employees = readEmployees();
    foreach ($employees as $emp) {
        if ((int)$emp['id'] === $id) {
            return $emp;
        }
    }
    return null;
}

/**
 * Menambahkan employee baru.
 */
function addEmployee(array $payload): array
{
    $employees = readEmployees();
    $newEmployee = [
        'id'         => generateNewId($employees),
        'name'       => trim($payload['name'] ?? ''),
        'lastName'   => trim($payload['lastName'] ?? ''),
        'email'      => trim($payload['email'] ?? ''),
        'officeCode' => trim($payload['officeCode'] ?? ''),
        'jobTitle'   => trim($payload['jobTitle'] ?? ''),
    ];
    $employees[] = $newEmployee;
    writeEmployees($employees);
    return $newEmployee;
}

/**
 * Memperbarui data employee berdasarkan ID.
 */
function updateEmployee(int $id, array $payload): bool
{
    $employees = readEmployees();
    $found = false;

    foreach ($employees as &$emp) {
        if ((int)$emp['id'] === $id) {
            $emp['name']       = trim($payload['name'] ?? $emp['name']);
            $emp['lastName']   = trim($payload['lastName'] ?? $emp['lastName']);
            $emp['email']      = trim($payload['email'] ?? $emp['email']);
            $emp['officeCode'] = trim($payload['officeCode'] ?? $emp['officeCode']);
            $emp['jobTitle']   = trim($payload['jobTitle'] ?? $emp['jobTitle']);
            $found = true;
            break;
        }
    }
    unset($emp);

    if ($found) {
        writeEmployees($employees);
    }
    return $found;
}

/**
 * Menghapus satu employee berdasarkan ID.
 */
function deleteEmployee(int $id): bool
{
    $employees = readEmployees();
    $filtered = array_filter($employees, fn($emp) => (int)$emp['id'] !== $id);

    if (count($filtered) === count($employees)) {
        return false; // tidak ada yang terhapus
    }

    writeEmployees($filtered);
    return true;
}

/**
 * Menghapus banyak employee sekaligus berdasarkan array ID.
 */
function deleteMultipleEmployees(array $ids): int
{
    $employees = readEmployees();
    $ids = array_map('intval', $ids);

    $before = count($employees);
    $filtered = array_filter($employees, fn($emp) => !in_array((int)$emp['id'], $ids, true));
    writeEmployees($filtered);

    return $before - count($filtered);
}

/**
 * Melakukan filter/pencarian data employee.
 * $filters adalah array asosiatif [kolom => keyword]
 * $globalSearch adalah keyword pencarian untuk semua kolom sekaligus.
 */
function searchEmployees(array $filters = [], string $globalSearch = ''): array
{
    $employees = readEmployees();

    // Filter per-kolom (search all pada masing masing header)
    foreach ($filters as $column => $keyword) {
        if ($keyword === '' || !in_array($column, ALLOWED_COLUMNS, true)) {
            continue;
        }
        $employees = array_filter($employees, function ($emp) use ($column, $keyword) {
            return stripos((string)$emp[$column], $keyword) !== false;
        });
    }

    // Global search di kolom manapun
    if ($globalSearch !== '') {
        $employees = array_filter($employees, function ($emp) use ($globalSearch) {
            foreach (ALLOWED_COLUMNS as $col) {
                if (stripos((string)$emp[$col], $globalSearch) !== false) {
                    return true;
                }
            }
            return false;
        });
    }

    return array_values($employees);
}
