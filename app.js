/**
 * app.js
 * Seluruh logika sisi client: memuat data via AJAX, render tabel,
 * search per kolom + global, modal Add/Edit/View, dan delete.
 * Tidak ada reload halaman untuk operasi CRUD (Single Page behaviour).
 */

const API_URL = 'api.php';

const COLUMNS = ['id', 'name', 'lastName', 'email', 'officeCode', 'jobTitle'];

// ------------------------------------------------------------------
// Helper: request ke API
// ------------------------------------------------------------------
async function apiRequest(action, { method = 'GET', params = {}, body = null } = {}) {
    let url = `${API_URL}?action=${encodeURIComponent(action)}`;

    if (method === 'GET' && Object.keys(params).length) {
        const qs = new URLSearchParams(params).toString();
        url += `&${qs}`;
    }

    const options = { method };
    if (body) {
        options.body = body;
    }

    const res = await fetch(url, options);
    const json = await res.json().catch(() => ({ success: false, message: 'Respons server tidak valid.' }));
    return { ok: res.ok, ...json };
}

// ------------------------------------------------------------------
// Toast notifikasi
// ------------------------------------------------------------------
function showToast(message, type = 'success') {
    const container = document.getElementById('toast');
    const item = document.createElement('div');
    item.className = `toast-item ${type}`;
    item.textContent = message;
    container.appendChild(item);
    setTimeout(() => item.remove(), 3200);
}

// ------------------------------------------------------------------
// Render tabel
// ------------------------------------------------------------------
function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str ?? '';
    return div.innerHTML;
}

function renderTable(employees) {
    const tbody = document.getElementById('tableBody');
    tbody.innerHTML = '';

    if (!employees.length) {
        tbody.innerHTML = `
            <tr>
                <td colspan="8" class="empty-state">Tidak ada data employee yang cocok dengan pencarian.</td>
            </tr>`;
        return;
    }

    employees.forEach(emp => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td><input type="checkbox" class="row-check" value="${emp.id}"></td>
            <td>${emp.id}</td>
            <td>${escapeHtml(emp.name)}</td>
            <td>${escapeHtml(emp.lastName)}</td>
            <td class="email-cell">${escapeHtml(emp.email)}</td>
            <td>${escapeHtml(emp.officeCode)}</td>
            <td>${escapeHtml(emp.jobTitle)}</td>
            <td>
                <div class="row-actions">
                    <button class="icon-btn edit" title="Edit" data-id="${emp.id}">&#9998;</button>
                    <button class="icon-btn view" title="Lihat" data-id="${emp.id}">&#128065;</button>
                    <button class="icon-btn del" title="Hapus" data-id="${emp.id}">&#128465;</button>
                </div>
            </td>`;
        tbody.appendChild(tr);
    });
}

// ------------------------------------------------------------------
// Load / Search data
// ------------------------------------------------------------------
async function loadEmployees() {
    const result = await apiRequest('list');
    if (result.success) {
        renderTable(result.data);
    } else {
        showToast(result.message || 'Gagal memuat data.', 'error');
    }
}

async function runSearch() {
    const params = {};
    COLUMNS.forEach(col => {
        const input = document.getElementById(`filter_${col}`);
        if (input) params[col] = input.value.trim();
    });
    params.q = document.getElementById('globalSearch').value.trim();

    const result = await apiRequest('search', { params });
    if (result.success) {
        renderTable(result.data);
    } else {
        showToast(result.message || 'Gagal mencari data.', 'error');
    }
}

function clearFiltering() {
    COLUMNS.forEach(col => {
        const input = document.getElementById(`filter_${col}`);
        if (input) input.value = '';
    });
    document.getElementById('globalSearch').value = '';
    loadEmployees();
}

// ------------------------------------------------------------------
// Modal handling
// ------------------------------------------------------------------
function openModal(id) {
    document.getElementById(id).classList.add('active');
}
function closeModal(id) {
    document.getElementById(id).classList.remove('active');
}

// ----- Add Employee -----
function openAddModal() {
    document.getElementById('addForm').reset();
    openModal('addModal');
}

async function submitAddForm(e) {
    e.preventDefault();
    const form = e.target;
    const body = new URLSearchParams(new FormData(form));

    const result = await apiRequest('add', { method: 'POST', body });
    if (result.success) {
        showToast(result.message, 'success');
        closeModal('addModal');
        loadEmployees();
    } else {
        showToast(result.message || 'Gagal menambahkan employee.', 'error');
    }
}

// ----- Edit Employee -----
async function openEditModal(id) {
    const result = await apiRequest('get', { params: { id } });
    if (!result.success) {
        showToast(result.message || 'Data tidak ditemukan.', 'error');
        return;
    }
    const emp = result.data;
    document.getElementById('edit_id').value = emp.id;
    document.getElementById('edit_name').value = emp.name;
    document.getElementById('edit_lastName').value = emp.lastName;
    document.getElementById('edit_email').value = emp.email;
    document.getElementById('edit_officeCode').value = emp.officeCode;
    document.getElementById('edit_jobTitle').value = emp.jobTitle;
    openModal('editModal');
}

async function submitEditForm(e) {
    e.preventDefault();
    const form = e.target;
    const body = new URLSearchParams(new FormData(form));

    const result = await apiRequest('update', { method: 'POST', body });
    if (result.success) {
        showToast(result.message, 'success');
        closeModal('editModal');
        loadEmployees();
    } else {
        showToast(result.message || 'Gagal memperbarui employee.', 'error');
    }
}

// ----- View Employee -----
async function openViewModal(id) {
    const result = await apiRequest('get', { params: { id } });
    if (!result.success) {
        showToast(result.message || 'Data tidak ditemukan.', 'error');
        return;
    }
    const emp = result.data;
    document.getElementById('view_id').textContent = emp.id;
    document.getElementById('view_name').textContent = emp.name;
    document.getElementById('view_lastName').textContent = emp.lastName;
    document.getElementById('view_email').textContent = emp.email;
    document.getElementById('view_officeCode').textContent = emp.officeCode;
    document.getElementById('view_jobTitle').textContent = emp.jobTitle;
    openModal('viewModal');
}

// ----- Delete Employee -----
let pendingDeleteId = null;

function askDelete(id) {
    pendingDeleteId = id;
    openModal('deleteModal');
}

async function confirmDelete() {
    if (!pendingDeleteId) return;
    const body = new URLSearchParams({ id: pendingDeleteId });
    const result = await apiRequest('delete', { method: 'POST', body });

    if (result.success) {
        showToast(result.message, 'success');
        loadEmployees();
    } else {
        showToast(result.message || 'Gagal menghapus employee.', 'error');
    }
    pendingDeleteId = null;
    closeModal('deleteModal');
}

// ------------------------------------------------------------------
// Event delegation untuk tombol aksi di tabel
// ------------------------------------------------------------------
document.addEventListener('click', (e) => {
    const editBtn = e.target.closest('.icon-btn.edit');
    const viewBtn = e.target.closest('.icon-btn.view');
    const delBtn = e.target.closest('.icon-btn.del');

    if (editBtn) openEditModal(editBtn.dataset.id);
    if (viewBtn) openViewModal(viewBtn.dataset.id);
    if (delBtn) askDelete(delBtn.dataset.id);
});

// ------------------------------------------------------------------
// Init saat halaman dimuat
// ------------------------------------------------------------------
document.addEventListener('DOMContentLoaded', () => {
    loadEmployees();

    document.getElementById('addEmployeeBtn').addEventListener('click', openAddModal);
    document.getElementById('clearFilterBtn').addEventListener('click', clearFiltering);
    document.getElementById('searchBtn').addEventListener('click', runSearch);
    document.getElementById('filterSearchBtn').addEventListener('click', runSearch);

    document.getElementById('globalSearch').addEventListener('keypress', (e) => {
        if (e.key === 'Enter') runSearch();
    });
    COLUMNS.forEach(col => {
        const input = document.getElementById(`filter_${col}`);
        if (input) {
            input.addEventListener('keypress', (e) => {
                if (e.key === 'Enter') runSearch();
            });
        }
    });

    document.getElementById('addForm').addEventListener('submit', submitAddForm);
    document.getElementById('editForm').addEventListener('submit', submitEditForm);
    document.getElementById('confirmDeleteBtn').addEventListener('click', confirmDelete);

    document.querySelectorAll('[data-close-modal]').forEach(btn => {
        btn.addEventListener('click', () => closeModal(btn.dataset.closeModal));
    });
});
