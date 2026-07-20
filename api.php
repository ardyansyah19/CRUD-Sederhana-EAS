<?php
/**
 * api.php
 * Endpoint tunggal untuk menangani seluruh operasi AJAX:
 * list, search, add, update, delete, delete_multiple.
 * Semua respons dalam format JSON.
 */

require_once __DIR__ . '/includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

$action = $_REQUEST['action'] ?? '';

try {
    switch ($action) {

        case 'list':
            echo json_encode([
                'success' => true,
                'data'    => readEmployees(),
            ]);
            break;

        case 'search':
            $filters = [
                'id'         => $_GET['id'] ?? '',
                'name'       => $_GET['name'] ?? '',
                'lastName'   => $_GET['lastName'] ?? '',
                'email'      => $_GET['email'] ?? '',
                'officeCode' => $_GET['officeCode'] ?? '',
                'jobTitle'   => $_GET['jobTitle'] ?? '',
            ];
            $globalSearch = $_GET['q'] ?? '';

            echo json_encode([
                'success' => true,
                'data'    => searchEmployees($filters, $globalSearch),
            ]);
            break;

        case 'get':
            $id = (int)($_GET['id'] ?? 0);
            $employee = getEmployeeById($id);
            if ($employee) {
                echo json_encode(['success' => true, 'data' => $employee]);
            } else {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Employee tidak ditemukan.']);
            }
            break;

        case 'add':
            $name = trim($_POST['name'] ?? '');
            $lastName = trim($_POST['lastName'] ?? '');
            $email = trim($_POST['email'] ?? '');

            if ($name === '' || $lastName === '' || $email === '') {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Nama, Last Name, dan E-Mail wajib diisi.']);
                break;
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Format E-Mail tidak valid.']);
                break;
            }

            $newEmployee = addEmployee($_POST);
            echo json_encode(['success' => true, 'message' => 'Employee berhasil ditambahkan.', 'data' => $newEmployee]);
            break;

        case 'update':
            $id = (int)($_POST['id'] ?? 0);
            if ($id <= 0) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'ID tidak valid.']);
                break;
            }
            if (isset($_POST['email']) && $_POST['email'] !== '' && !filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Format E-Mail tidak valid.']);
                break;
            }

            $updated = updateEmployee($id, $_POST);
            if ($updated) {
                echo json_encode(['success' => true, 'message' => 'Employee berhasil diperbarui.']);
            } else {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Employee tidak ditemukan.']);
            }
            break;

        case 'delete':
            $id = (int)($_POST['id'] ?? $_GET['id'] ?? 0);
            $deleted = deleteEmployee($id);
            if ($deleted) {
                echo json_encode(['success' => true, 'message' => 'Employee berhasil dihapus.']);
            } else {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Employee tidak ditemukan.']);
            }
            break;

        case 'delete_multiple':
            $ids = $_POST['ids'] ?? [];
            if (!is_array($ids) || empty($ids)) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Tidak ada employee yang dipilih.']);
                break;
            }
            $count = deleteMultipleEmployees($ids);
            echo json_encode(['success' => true, 'message' => "$count employee berhasil dihapus."]);
            break;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Action tidak dikenali.']);
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan server: ' . $e->getMessage()]);
}
