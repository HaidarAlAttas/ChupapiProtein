/**
 * CustomerPage - admin page for managing customer accounts (UC-01).
 * Author: <your name>
 */
import { useEffect, useState } from 'react';
import apiClient from '../api/api-client';

const emptyForm = {
  name: '',
  email: '',
  phone: '',
  shipping_address: '',
  password: '',
  password_confirmation: '',
};

export default function CustomerPage() {
  const [customers, setCustomers] = useState([]);
  const [form, setForm] = useState(emptyForm);
  const [editingId, setEditingId] = useState(null);
  const [keyword, setKeyword] = useState('');
  const [message, setMessage] = useState('');

  // Data display: fetch all customers
  const loadCustomers = async () => {
    const response = await apiClient.get('/customers');
    setCustomers(response.data);
  };

  useEffect(() => { loadCustomers(); }, []);

  // Show the first validation error from Laravel (422), or a fallback message
  const showError = (error) => {
    const errors = error.response?.data?.errors;
    if (errors) {
      setMessage(Object.values(errors)[0][0]);
    } else {
      setMessage(error.response?.data?.message ?? 'Something went wrong.');
    }
  };

  // Search: show results, or the "not found" message from the API
  const handleSearch = async (event) => {
    event.preventDefault();
    try {
      const response = await apiClient.get('/customers/search', { params: { keyword } });
      setCustomers(response.data.data);
      setMessage(response.data.message);
    } catch (error) {
      setCustomers([]);
      setMessage(error.response?.data?.message ?? 'Not found.');
    }
  };

  // Create (POST) or edit (PUT), then show the saved data and refresh the table
  const handleSubmit = async (event) => {
    event.preventDefault();
    try {
      if (editingId) {
        const response = await apiClient.put(`/customers/${editingId}`, form);
        const c = response.data;
        setMessage(`Updated -> ${c.name} | ${c.email} | ${c.phone ?? '-'} | ${c.shipping_address ?? '-'}`);
      } else {
        const response = await apiClient.post('/customers', form);
        setMessage(`Created -> ${response.data.name} (${response.data.email})`);
      }
      setForm(emptyForm);
      setEditingId(null);
      loadCustomers();
    } catch (error) {
      showError(error);
    }
  };

  // Fill the form with the selected customer (password left blank)
  const startEdit = (customer) => {
    setEditingId(customer.id);
    setForm({
      name: customer.name,
      email: customer.email,
      phone: customer.phone ?? '',
      shipping_address: customer.shipping_address ?? '',
      password: '',
      password_confirmation: '',
    });
  };

  // Delete: confirm with all attributes, then refresh the table
  const handleDelete = async (customer) => {
    const confirmed = window.confirm(
      `Delete this customer?\n\nID: ${customer.id}\nName: ${customer.name}\n` +
      `Email: ${customer.email}\nPhone: ${customer.phone ?? '-'}\n` +
      `Shipping address: ${customer.shipping_address ?? '-'}\n` +
      `Registered: ${new Date(customer.created_at).toLocaleDateString()}`
    );
    if (!confirmed) return;

    try {
      const response = await apiClient.delete(`/customers/${customer.id}`);
      setMessage(response.data.message);
      loadCustomers();
    } catch (error) {
      showError(error);
    }
  };

  const updateField = (field) => (e) => setForm({ ...form, [field]: e.target.value });

  return (
    <section>
      <h1>Manage Customer Accounts</h1>

      <form onSubmit={handleSubmit}>
        <input placeholder="Full name" value={form.name} onChange={updateField('name')} />
        <input placeholder="Email" type="email" value={form.email} onChange={updateField('email')} />
        <input placeholder="Phone" value={form.phone} onChange={updateField('phone')} />
        <input placeholder="Shipping address" value={form.shipping_address}
          onChange={updateField('shipping_address')} />
        <input placeholder={editingId ? 'New password (leave blank to keep)' : 'Password'}
          type="password" value={form.password} onChange={updateField('password')} />
        <input placeholder="Confirm password" type="password"
          value={form.password_confirmation} onChange={updateField('password_confirmation')} />
        <button type="submit">{editingId ? 'Save changes' : 'Add customer'}</button>
        {editingId && (
          <button type="button" onClick={() => { setEditingId(null); setForm(emptyForm); }}>
            Cancel
          </button>
        )}
      </form>

      <form onSubmit={handleSearch}>
        <input placeholder="Search by name, email or phone" value={keyword}
          onChange={(e) => setKeyword(e.target.value)} />
        <button type="submit">Search</button>
        <button type="button"
          onClick={() => { setKeyword(''); setMessage(''); loadCustomers(); }}>
          Show all
        </button>
      </form>

      {message && <p className="message">{message}</p>}

      <table>
        <thead>
          <tr>
            <th>ID</th><th>Name</th><th>Email</th><th>Phone</th>
            <th>Shipping address</th><th>Registered</th><th>Actions</th>
          </tr>
        </thead>
        <tbody>
          {customers.map((customer) => (
            <tr key={customer.id}>
              <td>{customer.id}</td>
              <td>{customer.name}</td>
              <td>{customer.email}</td>
              <td>{customer.phone ?? '-'}</td>
              <td>{customer.shipping_address ?? '-'}</td>
              <td>{new Date(customer.created_at).toLocaleDateString()}</td>
              <td>
                <button onClick={() => startEdit(customer)}>Edit</button>
                <button onClick={() => handleDelete(customer)}>Delete</button>
              </td>
            </tr>
          ))}
        </tbody>
      </table>
    </section>
  );
}