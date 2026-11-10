/**
 * ProductPage - admin page for managing products and categories (UC-05 & UC-06).
 * Author: Afif
 */
import { useEffect, useState } from 'react';
import apiClient from '../api/api-client';

const emptyForm = {
  category_id: '',
  name: '',
  brand: '',
  price: '',
  description: '',
  image_url: '',
};

export default function ProductPage() {
  const [products, setProducts] = useState([]);
  const [categories, setCategories] = useState([]);
  const [form, setForm] = useState(emptyForm);
  const [editingId, setEditingId] = useState(null);
  const [keyword, setKeyword] = useState('');
  const [selectedCategory, setSelectedCategory] = useState('');
  const [message, setMessage] = useState('');
  const [loading, setLoading] = useState(false);

  // Helper to safely extract array data whether Laravel returns a collection or paginator
  const extractData = (response) => {
    const data = response.data;
    if (Array.isArray(data)) return data;
    if (data && Array.isArray(data.data)) return data.data;
    return [];
  };

  // Fetch all products and categories on mount
  const loadInitialData = async () => {
    setLoading(true);
    try {
      const [catRes, prodRes] = await Promise.all([
        apiClient.get('/categories'),
        apiClient.get('/products')
      ]);
      setCategories(extractData(catRes));
      setProducts(extractData(prodRes));
    } catch (error) {
      showError(error);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    loadInitialData();
  }, []);

  // Show validation error from Laravel (422) or fallback message
  const showError = (error) => {
    const errors = error.response?.data?.errors;
    if (errors) {
      setMessage(Object.values(errors)[0][0]);
    } else {
      setMessage(error.response?.data?.message ?? 'Something went wrong.');
    }
  };

  // Search by keyword and optional category filter
  const handleSearch = async (event) => {
    event.preventDefault();
    setLoading(true);
    try {
      const params = {};
      if (keyword) params.keyword = keyword;
      if (selectedCategory) params.category_id = selectedCategory;

      const response = await apiClient.get('/products', { params });
      const resultList = extractData(response);
      setProducts(resultList);
      setMessage(resultList.length === 0 ? 'No products found.' : `Found ${resultList.length} product(s).`);
    } catch (error) {
      setProducts([]);
      showError(error);
    } finally {
      setLoading(false);
    }
  };

  // Create (POST) or edit (PUT) product
  const handleSubmit = async (event) => {
    event.preventDefault();
    setLoading(true);
    try {
      if (editingId) {
        const response = await apiClient.put(`/products/${editingId}`, form);
        const p = response.data;
        setMessage(`Updated product -> ${p.name} (${p.brand})`);
      } else {
        const response = await apiClient.post('/products', form);
        setMessage(`Created product -> ${response.data.name} (${response.data.brand})`);
      }
      setForm(emptyForm);
      setEditingId(null);
      
      // Refresh list
      const res = await apiClient.get('/products');
      setProducts(extractData(res));
    } catch (error) {
      showError(error);
    } finally {
      setLoading(false);
    }
  };

  // Fill form for editing
  const startEdit = (product) => {
    setEditingId(product.id);
    setForm({
      category_id: product.category_id ?? '',
      name: product.name ?? '',
      brand: product.brand ?? '',
      price: product.price ?? '',
      description: product.description ?? '',
      image_url: product.image_url ?? '',
    });
    window.scrollTo({ top: 0, behavior: 'smooth' });
  };

  // Delete with detailed confirmation showing all required attributes
  const handleDelete = async (product) => {
    const confirmed = window.confirm(
      `Delete this product?\n\nID: ${product.id}\nName: ${product.name}\n` +
      `Brand: ${product.brand}\nCategory: ${product.category?.name ?? '-'}\n` +
      `Price: RM ${Number(product.price).toFixed(2)}\nDescription: ${product.description ?? '-'}`
    );
    if (!confirmed) return;

    try {
      const response = await apiClient.delete(`/products/${product.id}`);
      setMessage(response.data.message ?? 'Product deleted successfully.');
      const res = await apiClient.get('/products');
      setProducts(extractData(res));
    } catch (error) {
      showError(error);
    }
  };

  const updateField = (field) => (e) => setForm({ ...form, [field]: e.target.value });

  const formatPrice = (amount) => `RM ${Number(amount).toFixed(2)}`;

  return (
    <section className="p-6 max-w-7xl mx-auto">
      <h1 className="text-2xl font-bold mb-6">Manage Products</h1>

      {/* Product Form */}
      <form onSubmit={handleSubmit} className="mb-6 p-4 border rounded bg-white shadow-sm grid grid-cols-1 md:grid-cols-2 gap-4">
        <h2 className="md:col-span-2 text-lg font-semibold">{editingId ? 'Edit Product' : 'Add New Product'}</h2>
        
        <select value={form.category_id} onChange={updateField('category_id')} required className="border p-2 rounded">
          <option value="">Select Category *</option>
          {categories.map((cat) => (
            <option key={cat.id} value={cat.id}>{cat.name}</option>
          ))}
        </select>

        <input placeholder="Product name *" value={form.name} onChange={updateField('name')} maxLength={150} required className="border p-2 rounded" />
        <input placeholder="Brand *" value={form.brand} onChange={updateField('brand')} maxLength={100} required className="border p-2 rounded" />
        <input placeholder="Price *" type="number" step="0.01" min="0" value={form.price} onChange={updateField('price')} required className="border p-2 rounded" />
        <input placeholder="Image URL" type="url" value={form.image_url} onChange={updateField('image_url')} className="border p-2 rounded md:col-span-2" />
        <textarea placeholder="Description" value={form.description} onChange={updateField('description')} className="border p-2 rounded md:col-span-2" />

        <div className="md:col-span-2 flex gap-2">
          <button type="submit" disabled={loading} className="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700 disabled:opacity-50">
            {loading ? 'Processing...' : (editingId ? 'Save changes' : 'Add product')}
          </button>
          {editingId && (
            <button type="button" onClick={() => { setEditingId(null); setForm(emptyForm); }} className="bg-gray-400 text-white px-4 py-2 rounded">
              Cancel
            </button>
          )}
        </div>
      </form>

      {/* Search & Filter Bar */}
      <form onSubmit={handleSearch} className="mb-6 flex gap-4 flex-wrap md:flex-nowrap">
        <input placeholder="Search by name or brand..." value={keyword} onChange={(e) => setKeyword(e.target.value)} className="border p-2 rounded flex-1 min-w-[200px]" />
        <select value={selectedCategory} onChange={(e) => setSelectedCategory(e.target.value)} className="border p-2 rounded">
          <option value="">All Categories</option>
          {categories.map((cat) => (
            <option key={cat.id} value={cat.id}>{cat.name}</option>
          ))}
        </select>
        <button type="submit" className="bg-gray-800 text-white px-4 py-2 rounded">Search</button>
        <button type="button" onClick={() => { setKeyword(''); setSelectedCategory(''); setMessage(''); loadInitialData(); }} className="bg-gray-200 px-4 py-2 rounded">
          Show all
        </button>
      </form>

      {message && <p className="mb-4 p-2 bg-blue-50 text-blue-800 rounded">{message}</p>}

      {/* Products Table Display */}
      <div className="bg-white rounded shadow overflow-x-auto">
        <table className="w-full text-left border-collapse">
          <thead>
            <tr className="bg-gray-100 border-b">
              <th className="p-3">Image</th>
              <th className="p-3">Name</th>
              <th className="p-3">Brand</th>
              <th className="p-3">Category</th>
              <th className="p-3">Price</th>
              <th className="p-3">Description</th>
              <th className="p-3 text-center">Actions</th>
            </tr>
          </thead>
          <tbody>
            {loading && products.length === 0 ? (
              <tr>
                <td colSpan="7" className="p-4 text-center text-gray-500">Loading products...</td>
              </tr>
            ) : products.length > 0 ? (
              products.map((product) => (
                <tr key={product.id} className="border-b hover:bg-gray-50">
                  <td className="p-3">
                    {product.image_url ? (
                      <img src={product.image_url} alt={product.name} className="w-12 h-12 object-cover rounded border" onError={(e) => { e.target.style.display = 'none'; }} />
                    ) : (
                      <div className="w-12 h-12 bg-gray-100 rounded border flex items-center justify-center text-xs text-gray-400">No img</div>
                    )}
                  </td>
                  <td className="p-3 font-medium">{product.name}</td>
                  <td className="p-3">{product.brand}</td>
                  <td className="p-3">{product.category?.name ?? 'N/A'}</td>
                  <td className="p-3">{formatPrice(product.price)}</td>
                  <td className="p-3 text-sm text-gray-600 truncate max-w-xs">{product.description ?? '-'}</td>
                  <td className="p-3 text-center space-x-2">
                    <button onClick={() => startEdit(product)} className="text-blue-600 hover:underline">Edit</button>
                    <button onClick={() => handleDelete(product)} className="text-red-600 hover:underline">Delete</button>
                  </td>
                </tr>
              ))
            ) : (
              <tr>
                <td colSpan="7" className="p-4 text-center text-gray-500">No products found.</td>
              </tr>
            )}
          </tbody>
        </table>
      </div>
    </section>
  );
}