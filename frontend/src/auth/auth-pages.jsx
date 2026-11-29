import { useState } from 'react';
import { Link, Navigate, useNavigate } from 'react-router-dom';
import { getErrorMessage } from '../api/api-client';
import { useAuth } from './auth-context';

export function LoginPage() {
  const { user, login } = useAuth();
  const navigate = useNavigate();
  const [form, setForm] = useState({ email: '', password: '' });
  const [message, setMessage] = useState('');
  const [busy, setBusy] = useState(false);

  if (user) return <Navigate to={user.role === 'admin' ? '/admin/products' : '/shop'} replace />;

  const update = (field) => (event) => setForm({ ...form, [field]: event.target.value });
  const submit = async (event) => {
    event.preventDefault();
    setBusy(true);
    setMessage('');
    try {
      const signedInUser = await login(form);
      navigate(signedInUser.role === 'admin' ? '/admin/products' : '/shop', { replace: true });
    } catch (error) {
      setMessage(getErrorMessage(error, 'Unable to sign in. Check your email and password.'));
    } finally {
      setBusy(false);
    }
  };

  return (
    <section className="auth-card card">
      <p className="eyebrow">WELCOME BACK</p>
      <h1>Sign in to ChupapiProtein</h1>
      <p className="muted">Access your account to browse products and manage your orders.</p>
      <form onSubmit={submit}>
        <div className="form-row"><label htmlFor="login-email">Email</label><input id="login-email" type="email" autoComplete="email" value={form.email} onChange={update('email')} required /></div>
        <div className="form-row"><label htmlFor="login-password">Password</label><input id="login-password" type="password" autoComplete="current-password" value={form.password} onChange={update('password')} required /></div>
        {message && <p className="message message-error">{message}</p>}
        <button className="button-primary" type="submit" disabled={busy}>{busy ? 'Signing in…' : 'Sign in'}</button>
      </form>
      <p className="auth-switch">New to ChupapiProtein? <Link to="/register">Create a customer account</Link></p>
    </section>
  );
}

export function RegisterPage() {
  const { user, register } = useAuth();
  const navigate = useNavigate();
  const [form, setForm] = useState({ name: '', email: '', phone: '', shipping_address: '', password: '', password_confirmation: '' });
  const [message, setMessage] = useState('');
  const [busy, setBusy] = useState(false);

  if (user) return <Navigate to={user.role === 'admin' ? '/admin/products' : '/shop'} replace />;

  const update = (field) => (event) => setForm({ ...form, [field]: event.target.value });
  const submit = async (event) => {
    event.preventDefault();
    setBusy(true);
    setMessage('');
    try {
      await register(form);
      navigate('/shop', { replace: true });
    } catch (error) {
      setMessage(getErrorMessage(error, 'Unable to create your account.'));
    } finally {
      setBusy(false);
    }
  };

  return (
    <section className="auth-card card">
      <p className="eyebrow">JOIN THE STORE</p>
      <h1>Create your account</h1>
      <p className="muted">Registration creates a customer account. Administrator access is assigned separately.</p>
      <form onSubmit={submit}>
        <div className="form-row"><label htmlFor="register-name">Full name</label><input id="register-name" value={form.name} onChange={update('name')} maxLength={100} required /></div>
        <div className="form-row"><label htmlFor="register-email">Email</label><input id="register-email" type="email" autoComplete="email" value={form.email} onChange={update('email')} required /></div>
        <div className="form-row"><label htmlFor="register-phone">Phone (optional)</label><input id="register-phone" value={form.phone} onChange={update('phone')} maxLength={20} /></div>
        <div className="form-row"><label htmlFor="register-address">Shipping address (optional)</label><textarea id="register-address" rows="3" value={form.shipping_address} onChange={update('shipping_address')} maxLength={500} /></div>
        <div className="form-row"><label htmlFor="register-password">Password</label><input id="register-password" type="password" autoComplete="new-password" value={form.password} onChange={update('password')} minLength={8} required /></div>
        <div className="form-row"><label htmlFor="register-confirm">Confirm password</label><input id="register-confirm" type="password" autoComplete="new-password" value={form.password_confirmation} onChange={update('password_confirmation')} minLength={8} required /></div>
        {message && <p className="message message-error">{message}</p>}
        <button className="button-primary" type="submit" disabled={busy}>{busy ? 'Creating account…' : 'Create account'}</button>
      </form>
      <p className="auth-switch">Already registered? <Link to="/login">Sign in</Link></p>
    </section>
  );
}
