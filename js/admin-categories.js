/**
 * admin-categories.js – logic for admin/categories.html (UC-10 Manage Product Categories).
 *
 * Functions are grouped by the Lab 3 & 4 activities:
 *   Data display  -> loadCategories(), renderTable()
 *   Create        -> openAddModal(), saveCategory()
 *   Search        -> searchCategories(), showAllCategories()
 *   Edit          -> openEditModal(), saveCategory(), showChangeSummary()
 *   Delete        -> openDeleteModal(), confirmDelete()
 *
 * Author : Syed Muhammad Haidar
 */

const API_BASE = '../php/';

let categoryModal;          // Bootstrap modal for add / edit
let deleteModal;            // Bootstrap modal for delete confirmation
let categoryToDelete = null;
let highlightId = null;     // row to highlight after add / edit

// ================================================================ start-up

document.addEventListener('DOMContentLoaded', () => {
    categoryModal = new bootstrap.Modal(document.getElementById('categoryModal'));
    deleteModal   = new bootstrap.Modal(document.getElementById('deleteModal'));

    document.getElementById('category-description')
        .addEventListener('input', updateDescriptionCount);

    // Only admins may use this page
    fetch(API_BASE + 'admin_check.php')
        .then(res => res.json())
        .then(data => {
            if (!data.isAdmin) {
                alert('Access denied. Admins only.');
                window.location.href = '../login.html';
            } else {
                loadCategories();
            }
        })
        .catch(() => window.location.href = '../login.html');
});

// ================================================================ helpers

/** Call a PHP endpoint and always return { ok, body } (body is the parsed JSON). */
async function callApi(file, options = {}) {
    try {
        const res  = await fetch(API_BASE + file, options);
        const body = await res.json();
        return { ok: res.ok, body };
    } catch (err) {
        return { ok: false, body: { status: 'error', message: 'Server error. Please try again.' } };
    }
}

/** POST a JSON object to an endpoint. */
function postJson(file, data) {
    return callApi(file, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
    });
}

/** Escape text before putting it into HTML (prevents broken layout and XSS). */
function escapeHtml(value) {
    if (value === null || value === undefined) return '';
    return String(value)
        .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
}

function showAlert(containerId, message, type = 'danger') {
    document.getElementById(containerId).innerHTML =
        `<div class="alert alert-${type} alert-dismissible fade show py-2" role="alert">
            ${escapeHtml(message)}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
         </div>`;
}

function clearMessages() {
    document.getElementById('alert-box').innerHTML = '';
    document.getElementById('change-summary').innerHTML = '';
}

function formatDate(value) {
    if (!value) return '-';
    const date = new Date(value.replace(' ', 'T'));
    return isNaN(date) ? value : date.toLocaleDateString();
}

function updateDescriptionCount() {
    const length = document.getElementById('category-description').value.length;
    document.getElementById('description-count').textContent = length;
}

// ================================================================ data display

/** Fetch every category and show it in the table. */
async function loadCategories() {
    const { ok, body } = await callApi('get_categories.php');
    if (!ok) {
        renderTable([], 'All categories');
        showAlert('alert-box', body.message || 'Could not load categories.');
        return;
    }
    renderTable(body.data, 'All categories');
}

/** Draw the table rows for a list of categories. */
function renderTable(categories, title) {
    document.getElementById('table-title').textContent = title;
    document.getElementById('table-count').textContent =
        `${categories.length} categor${categories.length === 1 ? 'y' : 'ies'}`;

    const tbody = document.getElementById('category-tbody');
    if (!categories.length) {
        tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-muted">No categories to display.</td></tr>';
        return;
    }

    tbody.innerHTML = categories.map(c => `
        <tr class="${c.id === highlightId ? 'table-success' : ''}">
            <td>${c.id}</td>
            <td class="fw-semibold">${escapeHtml(c.name)}</td>
            <td>${c.description ? escapeHtml(c.description) : '<span class="text-muted">-</span>'}</td>
            <td class="text-center"><span class="badge bg-secondary">${c.product_count}</span></td>
            <td>${formatDate(c.created_at)}</td>
            <td class="text-nowrap">
                <button class="btn btn-sm btn-outline-primary me-1" onclick="openEditModal(${c.id})">✏️ Edit</button>
                <button class="btn btn-sm btn-outline-danger" onclick="openDeleteModal(${c.id})">🗑️ Delete</button>
            </td>
        </tr>`).join('');
}

// ================================================================ search

/** Search by keyword and show the matching categories, or a "not found" message. */
async function searchCategories(event) {
    event.preventDefault();
    clearMessages();
    highlightId = null;

    const keyword = document.getElementById('search-keyword').value.trim();
    if (!keyword) {
        showAlert('alert-box', 'Please enter a keyword to search.', 'warning');
        return;
    }

    const { body } = await callApi('search_categories.php?keyword=' + encodeURIComponent(keyword));

    if (body.status === 'success') {
        renderTable(body.data, `Search results for "${keyword}"`);
        showAlert('alert-box', body.message, 'info');
    } else if (body.status === 'not_found') {
        renderTable([], `Search results for "${keyword}"`);
        showAlert('alert-box', body.message, 'warning');
    } else {
        showAlert('alert-box', body.message || 'Search failed.');
    }
}

/** Clear the search and show every category again. */
function showAllCategories() {
    document.getElementById('search-keyword').value = '';
    clearMessages();
    highlightId = null;
    loadCategories();
}

// ================================================================ create & edit

/** Open the empty form for a new category. */
function openAddModal() {
    document.getElementById('category-modal-title').textContent = 'Add New Category';
    document.getElementById('category-save-btn').textContent    = 'Add Category';
    document.getElementById('category-id').value          = '';
    document.getElementById('category-name').value        = '';
    document.getElementById('category-description').value = '';
    document.getElementById('form-alert').innerHTML       = '';
    updateDescriptionCount();
    categoryModal.show();
}

/** Look up the latest data of a category, then open the form filled with it. */
async function openEditModal(id) {
    const { body } = await callApi('get_category.php?id=' + id);
    if (body.status !== 'success') {
        showAlert('alert-box', body.message || 'Category not found.', 'warning');
        loadCategories();
        return;
    }
    const category = body.data;
    document.getElementById('category-modal-title').textContent = `Edit Category #${category.id}`;
    document.getElementById('category-save-btn').textContent    = 'Save Changes';
    document.getElementById('category-id').value          = category.id;
    document.getElementById('category-name').value        = category.name;
    document.getElementById('category-description').value = category.description || '';
    document.getElementById('form-alert').innerHTML       = '';
    updateDescriptionCount();
    categoryModal.show();
}

/** Validate the form, then create (no ID) or update (with ID) the category. */
async function saveCategory(event) {
    event.preventDefault();

    const id          = document.getElementById('category-id').value;
    const name        = document.getElementById('category-name').value.trim();
    const description = document.getElementById('category-description').value.trim();

    // Client-side checks (the server checks again)
    if (!name) {
        showAlert('form-alert', 'Category name is required.');
        return;
    }
    if (name.length > 100) {
        showAlert('form-alert', 'Category name must be 100 characters or fewer.');
        return;
    }

    const isEdit = id !== '';
    const { ok, body } = isEdit
        ? await postJson('admin_edit_category.php', { id: Number(id), name, description })
        : await postJson('admin_add_category.php', { name, description });

    if (!ok || body.status !== 'success') {
        showAlert('form-alert', body.message || 'Could not save the category.');
        return;
    }

    categoryModal.hide();
    clearMessages();
    document.getElementById('search-keyword').value = '';

    if (isEdit) {
        highlightId = body.data.after.id;
        showAlert('alert-box', '✅ ' + body.message, 'success');
        showChangeSummary(body.data.before, body.data.after);
    } else {
        highlightId = body.data.id;
        showAlert('alert-box', '✅ ' + body.message, 'success');
    }
    loadCategories();
}

/** Show the old and new values side by side so the admin can confirm the edit. */
function showChangeSummary(before, after) {
    const row = (label, oldValue, newValue) => {
        const changed = (oldValue || '') !== (newValue || '');
        return `<tr class="${changed ? 'table-warning' : ''}">
                    <th class="w-25">${label}</th>
                    <td>${escapeHtml(oldValue) || '-'}</td>
                    <td class="fw-semibold">${escapeHtml(newValue) || '-'}</td>
                </tr>`;
    };

    document.getElementById('change-summary').innerHTML = `
        <div class="bg-white rounded-3 shadow-sm p-3 mb-3 border border-success">
            <h6 class="fw-bold mb-2">Edited category #${after.id}</h6>
            <table class="table table-sm mb-0">
                <thead><tr><th>Field</th><th>Before</th><th>After</th></tr></thead>
                <tbody>
                    ${row('Name', before.name, after.name)}
                    ${row('Description', before.description, after.description)}
                </tbody>
            </table>
        </div>`;
}

// ================================================================ delete

/** Look up the category and show all its attributes in the confirm dialog. */
async function openDeleteModal(id) {
    const { body } = await callApi('get_category.php?id=' + id);
    if (body.status !== 'success') {
        showAlert('alert-box', body.message || 'Category not found.', 'warning');
        loadCategories();
        return;
    }

    categoryToDelete = body.data;
    const c = categoryToDelete;
    document.getElementById('delete-alert').innerHTML = '';
    document.getElementById('delete-details').innerHTML = `
        <tr><th class="w-25">ID</th><td>${c.id}</td></tr>
        <tr><th>Name</th><td>${escapeHtml(c.name)}</td></tr>
        <tr><th>Description</th><td>${escapeHtml(c.description) || '-'}</td></tr>
        <tr><th>Products</th><td>${c.product_count}</td></tr>
        <tr><th>Created</th><td>${formatDate(c.created_at)}</td></tr>`;

    // A category that still has products cannot be deleted
    const deleteButton = document.getElementById('confirm-delete-btn');
    deleteButton.disabled = c.product_count > 0;
    if (c.product_count > 0) {
        showAlert('delete-alert',
            `This category still has ${c.product_count} product(s). Move them to another category first.`,
            'warning');
    }
    deleteModal.show();
}

/** Delete after the admin confirms, then refresh the table to show it is gone. */
async function confirmDelete() {
    if (!categoryToDelete) return;

    const { ok, body } = await postJson('admin_delete_category.php', { id: categoryToDelete.id });

    if (!ok || body.status !== 'success') {
        showAlert('delete-alert', body.message || 'Could not delete the category.');
        return;
    }

    deleteModal.hide();
    clearMessages();
    highlightId = null;
    categoryToDelete = null;
    document.getElementById('search-keyword').value = '';
    showAlert('alert-box', '🗑️ ' + body.message + ' The list below shows the remaining categories.', 'success');
    loadCategories();
}

// ================================================================ session

function adminLogout() {
    fetch(API_BASE + 'logout.php').then(() => window.location.href = '../login.html');
}
