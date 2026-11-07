/**
 * inventory-page.jsx – admin page for UC-11 Manage Inventory Levels.
 *
 * Sections on the page, matching the Lab 3 – 6 functions:
 *   1. Create  – "Add a stock record" form with a product drop-down
 *                (fetchAllProducts -> GET /api/inventories/product-options,
 *                 handleSubmit -> POST /api/inventories)
 *   2. Search  – product name / brand keyword and a "Low stock only" checkbox
 *                (handleSearch -> GET /api/inventories/search)
 *   3. Edit    – Edit button fills the form (startEdit -> handleSubmit -> PUT /api/inventories/{id}),
 *                then a Before / After table shows what changed
 *   4. Delete  – Delete button opens a confirm box with every attribute
 *                (askDelete -> confirmDelete -> DELETE /api/inventories/{id})
 *   5. Display – table of all stock records with a red LOW STOCK label
 *                (loadInventories -> GET /api/inventories), reloaded after every change
 *   6. Restock – Restock button asks how many units arrived
 *                (askRestock -> confirmRestock -> POST /api/inventories/{id}/restock)
 *
 * Author: Rayyan Bin Abdul Rahman
 */
import { useEffect, useState } from 'react';
import apiClient, { getErrorMessage } from '../api/api-client';

const EMPTY_FORM = { product_id: '', quantity: '', low_stock_threshold: '5' };
const MAX_QUANTITY = 100000; // same limit as the API (InventoryRequest::MAX_QUANTITY)

/** Format a date from the API as e.g. "7 Nov 2026, 10:45". */
function formatDate(value) {
  if (!value) return '-';
  return new Date(value).toLocaleString('en-MY', { dateStyle: 'medium', timeStyle: 'short' });
}

/** Product name with brand, e.g. "Whey Chocolate (USN)". */
function productLabel(product) {
  if (!product) return '(product removed)';
  return product.brand ? `${product.name} (${product.brand})` : product.name;
}

/** Check a whole number between 0 and MAX_QUANTITY; returns an error message or ''. */
function checkWholeNumber(value, label, minimum = 0) {
  if (String(value).trim() === '') return `${label} is required.`;
  const number = Number(value);
  if (!Number.isInteger(number)) return `${label} must be a whole number.`;
  if (number < minimum) return minimum === 0 ? `${label} cannot be negative.` : `${label} must be at least ${minimum}.`;
  if (number > MAX_QUANTITY) return `${label} cannot be more than ${MAX_QUANTITY}.`;
  return '';
}

/** Ask the API for every stock record. Never throws. */
async function fetchAllInventories() {
  try {
    const response = await apiClient.get('/inventories');
    return { inventories: response.data.data, error: '' };
  } catch (error) {
    return { inventories: [], error: getErrorMessage(error, 'Could not load stock records.') };
  }
}

/** Ask the API for every product (for the drop-down). Never throws. */
async function fetchAllProducts() {
  try {
    const response = await apiClient.get('/inventories/product-options');
    return { products: response.data.data, error: '' };
  } catch (error) {
    return { products: [], error: getErrorMessage(error, 'Could not load products for the drop-down.') };
  }
}

/** Turn a 422 validation response into { field: firstMessage }. */
function toFieldErrors(error) {
  const errors = {};
  Object.entries(error.response?.data?.errors ?? {}).forEach(([field, messages]) => {
    errors[field] = messages[0];
  });
  return errors;
}

/** Red LOW STOCK or green IN STOCK label. */
function StockBadge({ low }) {
  const style = { whiteSpace: 'nowrap' }; // keep the label on one line
  return low
    ? <span className="badge badge-fail" style={style}>LOW STOCK</span>
    : <span className="badge badge-ok" style={style}>IN STOCK</span>;
}

export default function InventoryPage() {
  const [inventories, setInventories] = useState([]);
  const [products, setProducts] = useState([]);
  const [tableTitle, setTableTitle] = useState('All stock records');
  const [form, setForm] = useState(EMPTY_FORM);
  const [editingId, setEditingId] = useState(null);
  const [fieldErrors, setFieldErrors] = useState({});
  const [keyword, setKeyword] = useState('');
  const [lowStockOnly, setLowStockOnly] = useState(false);
  const [message, setMessage] = useState(null);             // { type: 'success' | 'error' | 'warning', text }
  const [changeSummary, setChangeSummary] = useState(null); // { before, after } after an edit
  const [highlightId, setHighlightId] = useState(null);
  const [inventoryToDelete, setInventoryToDelete] = useState(null);
  const [inventoryToRestock, setInventoryToRestock] = useState(null);
  const [restockAmount, setRestockAmount] = useState('');
  const [restockError, setRestockError] = useState('');
  const [saving, setSaving] = useState(false);

  // ===================================================== 5. Data display

  /** Show every stock record in the table. */
  const loadInventories = async () => {
    const result = await fetchAllInventories();
    setInventories(result.inventories);
    setTableTitle('All stock records');
    if (result.error) setMessage({ type: 'error', text: result.error });
  };

  useEffect(() => {
    let active = true;
    Promise.all([fetchAllInventories(), fetchAllProducts()]).then(([stock, productList]) => {
      if (!active) return;
      setInventories(stock.inventories);
      setProducts(productList.products);
      const error = stock.error || productList.error;
      if (error) setMessage({ type: 'error', text: error });
    });
    return () => {
      active = false;
    };
  }, []);

  /** IDs of products that already have a stock record (they cannot be added twice). */
  const productIdsWithStock = new Set(inventories.map((item) => item.product_id));

  // ===================================================== 1. Create  &  3. Edit

  /** Check the form on the page first (the API checks again). Returns true when valid. */
  const validateForm = () => {
    const errors = {};
    if (!form.product_id) errors.product_id = 'Please choose a product.';
    const quantityError = checkWholeNumber(form.quantity, 'Quantity');
    if (quantityError) errors.quantity = quantityError;
    const thresholdError = checkWholeNumber(form.low_stock_threshold, 'Low stock threshold');
    if (thresholdError) errors.low_stock_threshold = thresholdError;
    setFieldErrors(errors);
    return Object.keys(errors).length === 0;
  };

  /** Validate the form, then create (POST) or save the edit (PUT). */
  const handleSubmit = async (event) => {
    event.preventDefault();
    if (!validateForm()) return;

    const payload = {
      product_id: Number(form.product_id),
      quantity: Number(form.quantity),
      low_stock_threshold: Number(form.low_stock_threshold),
    };

    setSaving(true);
    try {
      if (editingId) {
        const response = await apiClient.put(`/inventories/${editingId}`, payload);
        setChangeSummary(response.data.data);
        setHighlightId(response.data.data.after.id);
        setMessage({ type: 'success', text: response.data.message });
      } else {
        const response = await apiClient.post('/inventories', payload);
        setChangeSummary(null);
        setHighlightId(response.data.data.id);
        setMessage({ type: 'success', text: response.data.message });
      }
      setForm(EMPTY_FORM);
      setEditingId(null);
      setKeyword('');
      setLowStockOnly(false);
      await loadInventories();
    } catch (error) {
      if (error.response?.status === 422 && error.response.data.errors) {
        setFieldErrors(toFieldErrors(error)); // show each message under its field
      } else {
        setMessage({ type: 'error', text: getErrorMessage(error) });
      }
    } finally {
      setSaving(false);
    }
  };

  /** Load the latest data of a stock record into the form for editing. */
  const startEdit = async (id) => {
    try {
      const response = await apiClient.get(`/inventories/${id}`);
      const item = response.data.data;
      setEditingId(item.id);
      setForm({
        product_id: String(item.product_id),
        quantity: String(item.quantity),
        low_stock_threshold: String(item.low_stock_threshold),
      });
      setFieldErrors({});
      setChangeSummary(null);
      setMessage({ type: 'warning', text: `Editing stock record #${item.id} (${productLabel(item.product)}). Change the fields and click "Save changes".` });
      window.scrollTo({ top: 0, behavior: 'smooth' });
    } catch (error) {
      setMessage({ type: 'error', text: getErrorMessage(error) });
      loadInventories();
    }
  };

  const cancelEdit = () => {
    setEditingId(null);
    setForm(EMPTY_FORM);
    setFieldErrors({});
    setMessage(null);
  };

  // ===================================================== 2. Search

  /** Search by product keyword and/or low stock; show the results or the "not found" message. */
  const handleSearch = async (event) => {
    event.preventDefault();
    setChangeSummary(null);
    setHighlightId(null);

    const trimmed = keyword.trim();
    if (!trimmed && !lowStockOnly) {
      setMessage({ type: 'warning', text: 'Please enter a product name or tick "Low stock only" to search.' });
      return;
    }

    const params = {};
    if (trimmed) params.keyword = trimmed;
    if (lowStockOnly) params.low_stock_only = 1;

    try {
      const response = await apiClient.get('/inventories/search', { params });
      setInventories(response.data.data);
      setMessage({ type: 'success', text: response.data.message });
    } catch (error) {
      setInventories([]);
      setMessage({ type: error.response?.status === 404 ? 'warning' : 'error', text: getErrorMessage(error) });
    }

    const parts = [];
    if (trimmed) parts.push(`"${trimmed}"`);
    if (lowStockOnly) parts.push('low stock only');
    setTableTitle(`Search results for ${parts.join(', ')}`);
  };

  const showAll = () => {
    setKeyword('');
    setLowStockOnly(false);
    setMessage(null);
    setChangeSummary(null);
    setHighlightId(null);
    loadInventories();
  };

  // ===================================================== 4. Delete

  /** Look up the stock record and open the confirm box showing all its attributes. */
  const askDelete = async (id) => {
    try {
      const response = await apiClient.get(`/inventories/${id}`);
      setInventoryToDelete(response.data.data);
    } catch (error) {
      setMessage({ type: 'error', text: getErrorMessage(error) });
      loadInventories();
    }
  };

  /** Delete after confirming, then reload the table to show it is gone. */
  const confirmDelete = async () => {
    try {
      const response = await apiClient.delete(`/inventories/${inventoryToDelete.id}`);
      setMessage({ type: 'success', text: `${response.data.message} The table below shows the remaining stock records.` });
      setChangeSummary(null);
      setHighlightId(null);
      setKeyword('');
      setLowStockOnly(false);
      await loadInventories();
    } catch (error) {
      setMessage({ type: 'error', text: getErrorMessage(error) });
    } finally {
      setInventoryToDelete(null);
    }
  };

  // ===================================================== 6. Restock

  /** Open the restock box for one stock record. */
  const askRestock = (item) => {
    setInventoryToRestock(item);
    setRestockAmount('');
    setRestockError('');
  };

  /** Add the delivered units, then reload the table and highlight the row. */
  const confirmRestock = async (event) => {
    event.preventDefault();
    const amountError = checkWholeNumber(restockAmount, 'Restock amount', 1);
    if (amountError) {
      setRestockError(amountError);
      return;
    }

    try {
      const response = await apiClient.post(`/inventories/${inventoryToRestock.id}/restock`, { amount: Number(restockAmount) });
      setMessage({ type: 'success', text: response.data.message });
      setChangeSummary(null);
      setHighlightId(response.data.data.id);
      setInventoryToRestock(null);
      setKeyword('');
      setLowStockOnly(false);
      await loadInventories();
    } catch (error) {
      if (error.response?.status === 422) {
        setRestockError(toFieldErrors(error).amount ?? getErrorMessage(error));
      } else {
        setInventoryToRestock(null);
        setMessage({ type: 'error', text: getErrorMessage(error) });
        loadInventories();
      }
    }
  };

  // ===================================================== page

  const summaryRows = changeSummary && [
    { label: 'Product', before: productLabel(changeSummary.before.product), after: productLabel(changeSummary.after.product) },
    { label: 'Quantity', before: changeSummary.before.quantity, after: changeSummary.after.quantity },
    { label: 'Low stock threshold', before: changeSummary.before.low_stock_threshold, after: changeSummary.after.low_stock_threshold },
    {
      label: 'Status',
      before: changeSummary.before.is_low_stock ? 'LOW STOCK' : 'IN STOCK',
      after: changeSummary.after.is_low_stock ? 'LOW STOCK' : 'IN STOCK',
    },
  ];

  return (
    <>
      <h1>Manage Inventory Levels</h1>

      {/* 1. Create / 3. Edit form */}
      <section className="card" id="inventory-form">
        <h2>{editingId ? `Edit stock record #${editingId}` : 'Add a stock record'}</h2>
        <form onSubmit={handleSubmit} noValidate>
          <div className="form-row">
            <label htmlFor="inventory-product">Product *</label>
            <select id="inventory-product" value={form.product_id}
                    onChange={(e) => setForm({ ...form, product_id: e.target.value })}>
              <option value="">-- Choose a product --</option>
              {products.map((product) => {
                const taken = productIdsWithStock.has(product.id) && String(product.id) !== form.product_id;
                return (
                  <option key={product.id} value={product.id} disabled={taken}>
                    {productLabel(product)}{taken ? ' – already has stock' : ''}
                  </option>
                );
              })}
            </select>
            {products.length === 0 && <span className="muted">No products found. Products must be added before they can be given stock.</span>}
            {fieldErrors.product_id && <span className="field-error">{fieldErrors.product_id}</span>}
          </div>
          <div className="form-row">
            <label htmlFor="inventory-quantity">Quantity in stock *</label>
            <input id="inventory-quantity" type="number" min={0} max={MAX_QUANTITY} step={1} placeholder="e.g. 25"
                   value={form.quantity} onChange={(e) => setForm({ ...form, quantity: e.target.value })} />
            {fieldErrors.quantity && <span className="field-error">{fieldErrors.quantity}</span>}
          </div>
          <div className="form-row">
            <label htmlFor="inventory-threshold">Low stock threshold *</label>
            <input id="inventory-threshold" type="number" min={0} max={MAX_QUANTITY} step={1}
                   value={form.low_stock_threshold}
                   onChange={(e) => setForm({ ...form, low_stock_threshold: e.target.value })} />
            <span className="muted">Shown as LOW STOCK when the quantity is at or below this number.</span>
            {fieldErrors.low_stock_threshold && <span className="field-error">{fieldErrors.low_stock_threshold}</span>}
          </div>
          <div className="form-actions">
            <button type="submit" className="button-primary" disabled={saving}>
              {editingId ? 'Save changes' : 'Add stock record'}
            </button>
            {editingId && <button type="button" className="button-secondary" onClick={cancelEdit}>Cancel</button>}
          </div>
        </form>
      </section>

      {/* 2. Search */}
      <section className="card">
        <form className="search-bar" onSubmit={handleSearch}>
          <input aria-label="Search stock records" maxLength={150} placeholder="Search by product name, brand or stock ID"
                 value={keyword} onChange={(e) => setKeyword(e.target.value)} />
          {/* inline style: the shared CSS makes every input full width, which a checkbox should not be */}
          <label style={{ display: 'flex', alignItems: 'center', gap: 6, fontWeight: 600, whiteSpace: 'nowrap' }}>
            <input type="checkbox" style={{ width: 'auto', minWidth: 0, flex: 'none' }}
                   checked={lowStockOnly} onChange={(e) => setLowStockOnly(e.target.checked)} />
            Low stock only
          </label>
          <button type="submit" className="button-primary">Search</button>
          <button type="button" className="button-secondary" onClick={showAll}>Show all</button>
        </form>
      </section>

      {/* Messages: success, not found, errors */}
      {message && <p className={`message message-${message.type}`} role="status">{message.text}</p>}

      {/* 3. Edit result: data before and after the change */}
      {changeSummary && (
        <section className="card change-summary">
          <h2>Edited stock record #{changeSummary.after.id}</h2>
          <div className="table-wrapper">
            <table className="data-table">
              <thead><tr><th>Field</th><th>Before</th><th>After</th></tr></thead>
              <tbody>
                {summaryRows.map((row) => (
                  <tr key={row.label} className={String(row.before) !== String(row.after) ? 'row-changed' : ''}>
                    <td>{row.label}</td>
                    <td>{row.before}</td>
                    <td><strong>{row.after}</strong></td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </section>
      )}

      {/* 5. Data display */}
      <section className="card">
        <div className="status-header">
          <h2>{tableTitle}</h2>
          <span className="muted">
            {inventories.length} {inventories.length === 1 ? 'record' : 'records'}
            {' · '}{inventories.filter((item) => item.is_low_stock).length} low stock
          </span>
        </div>
        <div className="table-wrapper">
          <table className="data-table">
            <thead>
              <tr>
                <th>ID</th><th>Product</th><th>Brand</th><th>Quantity</th><th>Threshold</th>
                <th>Status</th><th>Updated</th><th>Actions</th>
              </tr>
            </thead>
            <tbody>
              {inventories.length === 0 && (
                <tr><td colSpan={8} className="empty-row">No stock records to display.</td></tr>
              )}
              {inventories.map((item) => (
                <tr key={item.id} className={item.id === highlightId ? 'row-highlight' : ''}>
                  <td>{item.id}</td>
                  <td><strong>{item.product?.name ?? '-'}</strong></td>
                  <td>{item.product?.brand ?? <span className="muted">-</span>}</td>
                  <td><strong>{item.quantity}</strong></td>
                  <td>{item.low_stock_threshold}</td>
                  <td><StockBadge low={item.is_low_stock} /></td>
                  <td>{formatDate(item.updated_at)}</td>
                  <td>
                    <div className="actions">
                      <button type="button" className="button-primary" onClick={() => askRestock(item)}>Restock</button>
                      <button type="button" className="button-secondary" onClick={() => startEdit(item.id)}>Edit</button>
                      <button type="button" className="button-danger" onClick={() => askDelete(item.id)}>Delete</button>
                    </div>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </section>

      {/* 4. Delete confirmation with every attribute */}
      {inventoryToDelete && (
        <div className="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="delete-title">
          <div className="modal">
            <h2 id="delete-title">Delete this stock record?</h2>
            <table className="details-table">
              <tbody>
                <tr><th>ID</th><td>{inventoryToDelete.id}</td></tr>
                <tr><th>Product</th><td>{productLabel(inventoryToDelete.product)}</td></tr>
                <tr><th>Quantity</th><td>{inventoryToDelete.quantity}</td></tr>
                <tr><th>Low stock threshold</th><td>{inventoryToDelete.low_stock_threshold}</td></tr>
                <tr><th>Status</th><td><StockBadge low={inventoryToDelete.is_low_stock} /></td></tr>
                <tr><th>Created</th><td>{formatDate(inventoryToDelete.created_at)}</td></tr>
                <tr><th>Updated</th><td>{formatDate(inventoryToDelete.updated_at)}</td></tr>
              </tbody>
            </table>
            <p className="muted">Only the stock record is deleted; the product stays. This cannot be undone.</p>
            <div className="form-actions">
              <button type="button" className="button-secondary" onClick={() => setInventoryToDelete(null)}>Cancel</button>
              <button type="button" className="button-primary" onClick={confirmDelete}>Yes, delete</button>
            </div>
          </div>
        </div>
      )}

      {/* 6. Restock box */}
      {inventoryToRestock && (
        <div className="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="restock-title">
          <div className="modal">
            <h2 id="restock-title">Restock {productLabel(inventoryToRestock.product)}</h2>
            <p>Current stock: <strong>{inventoryToRestock.quantity}</strong> units</p>
            <form onSubmit={confirmRestock} noValidate>
              <div className="form-row">
                <label htmlFor="restock-amount">How many units arrived? *</label>
                <input id="restock-amount" type="number" min={1} max={MAX_QUANTITY} step={1} autoFocus
                       value={restockAmount} onChange={(e) => setRestockAmount(e.target.value)} />
                {restockError && <span className="field-error">{restockError}</span>}
              </div>
              <div className="form-actions">
                <button type="button" className="button-secondary" onClick={() => setInventoryToRestock(null)}>Cancel</button>
                <button type="submit" className="button-primary">Add stock</button>
              </div>
            </form>
          </div>
        </div>
      )}
    </>
  );
}
