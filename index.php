<?php
/**
 * index.php
 * Halaman utama menampilkan daftar Employee.
 * Data awal dirender langsung dari server (PHP), kemudian
 * pencarian & aksi CRUD selanjutnya ditangani via AJAX (app.js -> api.php).
 */
require_once __DIR__ . '/includes/functions.php';

$employees = readEmployees();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee - CRUD JSON</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <div class="topbar">Employee</div>

    <div class="container">

        <!-- Toolbar -->
        <div class="toolbar">
            <div class="toolbar-left">
                <button class="btn btn-primary" id="addEmployeeBtn">+ ADD EMPLOYEE</button>
                <button class="btn btn-cyan" id="clearFilterBtn">&#8635; CLEAR FILTERING</button>
            </div>

            <div class="search-box">
                <span class="icon">&#128269;</span>
                <input type="text" id="globalSearch" placeholder="Search all">
            </div>
        </div>

        <div class="btn-search-row">
            <button class="btn btn-red" id="searchBtn">SEARCH</button>
        </div>

        <!-- Card / Table -->
        <div class="card">
            <div class="table-scroll">
                <table class="employee-table">
                    <thead>
                        <tr>
                            <th>Actions</th>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Last Name</th>
                            <th>E-Mail</th>
                            <th class="sortable">OfficeCode</th>
                            <th>JobTitle</th>
                            <th>Actions</th>
                        </tr>
                        <tr class="filter-row">
                            <td><button class="btn btn-purple" id="filterSearchBtn" title="Cari">&#8635;</button></td>
                            <td><input type="text" id="filter_id" placeholder="Search ID"></td>
                            <td><input type="text" id="filter_name" placeholder="Search Name"></td>
                            <td><input type="text" id="filter_lastName" placeholder="Search Last Name"></td>
                            <td><input type="text" id="filter_email" placeholder="Search E-Mail"></td>
                            <td><input type="text" id="filter_officeCode" placeholder="Search OfficeCode"></td>
                            <td><input type="text" id="filter_jobTitle" placeholder="Search JobTitle"></td>
                            <td></td>
                        </tr>
                    </thead>
                    <tbody id="tableBody">
                        <!-- Diisi otomatis oleh app.js melalui AJAX -->
                        <tr>
                            <td colspan="8" class="empty-state">Memuat data...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ============ Modal: Add Employee ============ -->
    <div class="modal-overlay" id="addModal">
        <div class="modal-box">
            <div class="modal-header">
                <span>Tambah Employee</span>
                <button class="close-btn" data-close-modal="addModal">&times;</button>
            </div>
            <form id="addForm">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Name</label>
                        <input type="text" name="name" required>
                    </div>
                    <div class="form-group">
                        <label>Last Name</label>
                        <input type="text" name="lastName" required>
                    </div>
                    <div class="form-group">
                        <label>E-Mail</label>
                        <input type="email" name="email" required>
                    </div>
                    <div class="form-group">
                        <label>OfficeCode</label>
                        <input type="text" name="officeCode">
                    </div>
                    <div class="form-group">
                        <label>JobTitle</label>
                        <input type="text" name="jobTitle">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" data-close-modal="addModal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ============ Modal: Edit Employee ============ -->
    <div class="modal-overlay" id="editModal">
        <div class="modal-box">
            <div class="modal-header">
                <span>Edit Employee</span>
                <button class="close-btn" data-close-modal="editModal">&times;</button>
            </div>
            <form id="editForm">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Name</label>
                        <input type="text" name="name" id="edit_name" required>
                    </div>
                    <div class="form-group">
                        <label>Last Name</label>
                        <input type="text" name="lastName" id="edit_lastName" required>
                    </div>
                    <div class="form-group">
                        <label>E-Mail</label>
                        <input type="email" name="email" id="edit_email" required>
                    </div>
                    <div class="form-group">
                        <label>OfficeCode</label>
                        <input type="text" name="officeCode" id="edit_officeCode">
                    </div>
                    <div class="form-group">
                        <label>JobTitle</label>
                        <input type="text" name="jobTitle" id="edit_jobTitle">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" data-close-modal="editModal">Batal</button>
                    <button type="submit" class="btn btn-primary">Update</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ============ Modal: View Employee ============ -->
    <div class="modal-overlay" id="viewModal">
        <div class="modal-box">
            <div class="modal-header">
                <span>Detail Employee</span>
                <button class="close-btn" data-close-modal="viewModal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="view-grid">
                    <div class="label">ID</div><div id="view_id"></div>
                    <div class="label">Name</div><div id="view_name"></div>
                    <div class="label">Last Name</div><div id="view_lastName"></div>
                    <div class="label">E-Mail</div><div id="view_email"></div>
                    <div class="label">OfficeCode</div><div id="view_officeCode"></div>
                    <div class="label">JobTitle</div><div id="view_jobTitle"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-close-modal="viewModal">Tutup</button>
            </div>
        </div>
    </div>

    <!-- ============ Modal: Confirm Delete ============ -->
    <div class="modal-overlay" id="deleteModal">
        <div class="modal-box">
            <div class="modal-header">
                <span>Konfirmasi Hapus</span>
                <button class="close-btn" data-close-modal="deleteModal">&times;</button>
            </div>
            <div class="modal-body">
                <p>Apakah Anda yakin ingin menghapus data employee ini? Tindakan ini tidak dapat dibatalkan.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-close-modal="deleteModal">Batal</button>
                <button type="button" class="btn btn-red" id="confirmDeleteBtn">Hapus</button>
            </div>
        </div>
    </div>

    <!-- Toast container -->
    <div id="toast"></div>

    <script src="assets/js/app.js"></script>
</body>
</html>
