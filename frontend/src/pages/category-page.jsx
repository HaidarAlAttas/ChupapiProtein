/**
 * category-page.jsx – admin page for UC-10 Manage Product Categories.
 *
 * Sections on the page, matching the Lab 3 & 4 functions:
 *   1. Create  – "Add a category" form (handleSubmit -> POST /api/categories)
 *   2. Search  – search bar (handleSearch -> GET /api/categories/search)
 *   3. Edit    – Edit button fills the form (startEdit -> handleSubmit -> PUT /api/categories/{id}),
 *                then a Before / After table shows what changed
 *   4. Delete  – Delete button opens a confirm box with every attribute
 *                (askDelete -> confirmDelete -> DELETE /api/categories/{id})
 *   5. Display – table of all categories (loadCategories -> GET /api/categories),
 *                reloaded after every create, edit and delete
 *
 * Author: Syed Muhammad Haidar
 */
import { useEffect, useState } from 'react';
import apiClient, { getErrorMessage } from '../api/api-client';

const EMPTY_FORM = { name: '', description: '' };

/** Format a date from the API as e.g. "22 Oct 2026, 10:45". */
function formatDate(value) {
  if (!value) return '-';
  return new Date(value).toLocaleString('en-MY', { dateStyle: 'medium', timeStyle: 'short' });
}

/** Ask the API for every category. Never throws. */
async function fetchAllCategories() {
  try {
    const response = await apiClient.get('/categories');
    return { categories: response.data.data, error: '' };
  } catch (error) {
    return { categories: [], error: getErrorMessage(error, 'Could not load categories.') };
  }
}

export default function CategoryPage() {
  const [categories, setCategories] = useState([]);
  const [tableTitle, setTableTitle] = useState('All categories');
  const [form, setForm] = useState(EMPTY_FORM);
  const [editingId, setEditingId] = useState(null);
  const [fieldErrors, setFieldErrors] = useState({});
  const [keyword, setKeyword] = useState('');
  const [message, setMessage] = useState(null);         // { type: 'success' | 'error' | 'warning', text }
  const [changeSummary, setChangeSummary] = useState(null); // { before, after } after an edit
  const [highlightId, setHighlightId] = useState(null);
  const [categoryToDelete, setCategoryToDelete] = useState(null);
  const [saving, setSaving] = useState(false);

  // ===================================================== 5. Data display

  /** Show every category in the table. */
  const loadCategories = async () => {
    const result = await fetchAllCategories();
    setCategories(result.categories);
    setTableTitle('All categories');
    if (result.error) setMessage({ type: 'error', text: result.error });
  };

  useEffect(() => {
    let active = true;
    fetchAllCategories().then((result) => {
      if (!active) return;
      setCategories(result.categories);
      if (result.error) setMessage({ type: 'error', text: result.error });
    });
    return () => {
      active = false;
    };
  }, []);

  // ===================================================== 1. Create  &  3. Edit

  /** Validate the form, then create (POST) or save the edit (PUT). */
  const handleSubmit = async (event) => {
    event.preventDefault();
    setFieldErrors({});

    // Client-side check (the API checks again)
    if (!form.name.trim()) {
      setFieldErrors({ name: 'Category name is required.' });
      return;
    }

    setSaving(true);
    try {
      if (editingId) {
        const response = await apiClient.put(`/categories/${editingId}`, form);
        setChangeSummary(response.data.data);
        setHighlightId(response.data.data.after.id);
        setMessage({ type: 'success', text: response.data.message });
      } else {
        const response = await apiClient.post('/categories', form);
        setChangeSummary(null);
        setHighlightId(response.data.data.id);
        setMessage({ type: 'success', text: response.data.message });
      }
      setForm(EMPTY_FORM);
      setEditingId(null);
      setKeyword('');
      await loadCategories();
    } catch (error) {
      if (error.response?.status === 422 && error.response.data.errors) {
        // Show each validation message under its field
        const errors = {};
        Object.entries(error.response.data.errors).forEach(([field, messages]) => {
          errors[field] = messages[0];
        });
        setFieldErrors(errors);
      } else {
        setMessage({ type: 'error', text: getErrorMessage(error) });
      }
    } finally {
      setSaving(false);
    }
  };

  /** Load the latest data of a category into the form for editing. */
  const startEdit = async (id) => {
    try {
      const response = await apiClient.get(`/categories/${id}`);
      const category = response.data.data;
      setEditingId(category.id);
      setForm({ name: category.name, description: category.description ?? '' });
      setFieldErrors({});
      setChangeSummary(null);
      setMessage({ type: 'warning', text: `Editing category #${category.id}. Change the fields and click "Save changes".` });
      window.scrollTo({ top: 0, behavior: 'smooth' });
    } catch (error) {
      setMessage({ type: 'error', text: getErrorMessage(error) });
      loadCategories();
    }
  };

  const cancelEdit = () => {
    setEditingId(null);
    setForm(EMPTY_FORM);
    setFieldErrors({});
    setMessage(null);
  };

  // ===================================================== 2. Search

  /** Search by keyword; show the results, or the "not found" message from the API. */
  const handleSearch = async (event) => {
    event.preventDefault();
    setChangeSummary(null);
    setHighlightId(null);

    if (!keyword.trim()) {
      setMessage({ type: 'warning', text: 'Please enter a keyword to search.' });
      return;
    }

    try {
      const response = await apiClient.get('/categories/search', { params: { keyword: keyword.trim() } });
      setCategories(response.data.data);
      setMessage({ type: 'success', text: response.data.message });
    } catch (error) {
      setCategories([]);
      setMessage({ type: error.response?.status === 404 ? 'warning' : 'error', text: getErrorMessage(error) });
    }
    setTableTitle(`Search results for "${keyword.trim()}"`);
  };

  const showAll = () => {
    setKeyword('');
    setMessage(null);
    setChangeSummary(null);
    setHighlightId(null);
    loadCategories();
  };

  // ===================================================== 4. Delete

  /** Look up the category and open the confirm box showing all its attributes. */
  const askDelete = async (id) => {
    try {
      const response = await apiClient.get(`/categories/${id}`);
      setCategoryToDelete(response.data.data);
    } catch (error) {
      setMessage({ type: 'error', text: getErrorMessage(error) });
      loadCategories();
    }
  };

  /** Delete after confirming, then reload the table to show it is gone. */
  const confirmDelete = async () => {
    try {
      const response = await apiClient.delete(`/categories/${categoryToDelete.id}`);
      setMessage({ type: 'success', text: `${response.data.message} The table below shows the remaining categories.` });
      setChangeSummary(null);
      setHighlightId(null);
      setKeyword('');
      await loadCategories();
    } catch (error) {
      setMessage({ type: 'error', text: getErrorMessage(error) });
    } finally {
      setCategoryToDelete(null);
    }
  };

  // ===================================================== page

  return (
    <>
      <h1>Manage Product Categories</h1>

      {/* 1. Create / 3. Edit form */}
      <section className="card" id="category-form">
        <h2>{editingId ? `Edit category #${editingId}` : 'Add a category'}</h2>
        <form onSubmit={handleSubmit} noValidate>
          <div className="form-row">
            <label htmlFor="category-name">Category name *</label>
            <input id="category-name" maxLength={100} placeholder="e.g. Protein Powders"
                   value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} />
            {fieldErrors.name && <span className="field-error">{fieldErrors.name}</span>}
          </div>
          <div className="form-row">
            <label htmlFor="category-description">Description</label>
            <textarea id="category-description" rows={3} maxLength={500}
                      placeholder="Short description shown to customers"
                      value={form.description} onChange={(e) => setForm({ ...form, description: e.target.value })} />
            <span className="muted">{form.description.length}/500 characters</span>
            {fieldErrors.description && <span className="field-error">{fieldErrors.description}</span>}
          </div>
          <div className="form-actions">
            <button type="submit" className="button-primary" disabled={saving}>
              {editingId ? 'Save changes' : 'Add category'}
            </button>
            {editingId && <button type="button" className="button-secondary" onClick={cancelEdit}>Cancel</button>}
          </div>
        </form>
      </section>

      {/* 2. Search */}
      <section className="card">
        <form className="search-bar" onSubmit={handleSearch}>
          <input aria-label="Search categories" maxLength={100} placeholder="Search by name, description or ID"
                 value={keyword} onChange={(e) => setKeyword(e.target.value)} />
          <button type="submit" className="button-primary">Search</button>
          <button type="button" className="button-secondary" onClick={showAll}>Show all</button>
        </form>
      </section>

      {/* Messages: success, not found, errors */}
      {message && <p className={`message message-${message.type}`} role="status">{message.text}</p>}

      {/* 3. Edit result: data before and after the change */}
      {changeSummary && (
        <section className="card change-summary">
          <h2>Edited category #{changeSummary.after.id}</h2>
          <div className="table-wrapper">
            <table className="data-table">
              <thead><tr><th>Field</th><th>Before</th><th>After</th></tr></thead>
              <tbody>
                {['name', 'description'].map((field) => {
                  const changed = (changeSummary.before[field] ?? '') !== (changeSummary.after[field] ?? '');
                  return (
                    <tr key={field} className={changed ? 'row-changed' : ''}>
                      <td className="capitalize">{field}</td>
                      <td>{changeSummary.before[field] ?? '-'}</td>
                      <td><strong>{changeSummary.after[field] ?? '-'}</strong></td>
                    </tr>
                  );
                })}
              </tbody>
            </table>
          </div>
        </section>
      )}

      {/* 5. Data display */}
      <section className="card">
        <div className="status-header">
          <h2>{tableTitle}</h2>
          <span className="muted">{categories.length} {categories.length === 1 ? 'category' : 'categories'}</span>
        </div>
        <div className="table-wrapper">
          <table className="data-table">
            <thead>
              <tr><th>ID</th><th>Name</th><th>Description</th><th>Created</th><th>Updated</th><th>Actions</th></tr>
            </thead>
            <tbody>
              {categories.length === 0 && (
                <tr><td colSpan={6} className="empty-row">No categories to display.</td></tr>
              )}
              {categories.map((category) => (
                <tr key={category.id} className={category.id === highlightId ? 'row-highlight' : ''}>
                  <td>{category.id}</td>
                  <td><strong>{category.name}</strong></td>
                  <td>{category.description ?? <span className="muted">-</span>}</td>
                  <td>{formatDate(category.created_at)}</td>
                  <td>{formatDate(category.updated_at)}</td>
                  <td>
                    <div className="actions">
                      <button type="button" className="button-secondary" onClick={() => startEdit(category.id)}>Edit</button>
                      <button type="button" className="button-danger" onClick={() => askDelete(category.id)}>Delete</button>
                    </div>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </section>

      {/* 4. Delete confirmation with every attribute */}
      {categoryToDelete && (
        <div className="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="delete-title">
          <div className="modal">
            <h2 id="delete-title">Delete this category?</h2>
            <table className="details-table">
              <tbody>
                <tr><th>ID</th><td>{categoryToDelete.id}</td></tr>
                <tr><th>Name</th><td>{categoryToDelete.name}</td></tr>
                <tr><th>Description</th><td>{categoryToDelete.description ?? '-'}</td></tr>
                <tr><th>Created</th><td>{formatDate(categoryToDelete.created_at)}</td></tr>
                <tr><th>Updated</th><td>{formatDate(categoryToDelete.updated_at)}</td></tr>
              </tbody>
            </table>
            <p className="muted">This cannot be undone.</p>
            <div className="form-actions">
              <button type="button" className="button-secondary" onClick={() => setCategoryToDelete(null)}>Cancel</button>
              <button type="button" className="button-primary" onClick={confirmDelete}>Yes, delete</button>
            </div>
          </div>
        </div>
      )}
    </>
  );
}
