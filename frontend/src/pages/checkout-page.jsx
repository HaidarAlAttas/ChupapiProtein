import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import apiClient, { getErrorMessage } from '../api/api-client';
import { useAuth } from '../auth/auth-context';

export default function CheckoutPage() {
  const { user } = useAuth();
  const [cart, setCart] = useState(null);
  const [address, setAddress] = useState(user?.shipping_address ?? '');
  const [order, setOrder] = useState(null);
  const [message, setMessage] = useState('');
  const [busy, setBusy] = useState(false);

  useEffect(() => { apiClient.get('/cart').then((response) => setCart(response.data.data)).catch((error) => setMessage(getErrorMessage(error))); }, []);

  const createOrder = async (event) => {
    event.preventDefault();
    setBusy(true); setMessage('');
    try {
      const response = await apiClient.post('/checkout', { shipping_address: address, payment_method: 'demo_card' });
      setOrder(response.data.data);
      setMessage(response.data.message);
    } catch (error) { setMessage(getErrorMessage(error)); }
    finally { setBusy(false); }
  };

  const pay = async () => {
    setBusy(true); setMessage('');
    try {
      const response = await apiClient.post(`/orders/${order.id}/pay`);
      setOrder(response.data.data);
      setMessage(response.data.message);
    } catch (error) { setMessage(getErrorMessage(error)); }
    finally { setBusy(false); }
  };

  if (order?.payment?.status === 'successful') {
    return <section className="card payment-success"><div className="success-mark">✓</div><p className="eyebrow">PAYMENT CONFIRMED</p><h1>Thank you for your order!</h1><p>Your demo payment was successful and your order is now being processed.</p><div className="success-details"><div><span>Order number</span><strong>#{order.id}</strong></div><div><span>Amount paid</span><strong>RM {Number(order.total_amount).toFixed(2)}</strong></div><div><span>Transaction reference</span><strong>{order.payment.transaction_reference}</strong></div></div><Link className="button-primary" to="/orders">View my orders</Link></section>;
  }

  return (
    <section className="checkout-page">
      <p className="eyebrow">FINAL STEP</p><h1>Checkout & payment</h1>
      {message && <p className="message message-info">{message}</p>}
      {!order ? <div className="checkout-grid"><form className="card" onSubmit={createOrder}><h2>Delivery information</h2><div className="form-row"><label htmlFor="shipping-address">Shipping address</label><textarea id="shipping-address" rows="4" maxLength={500} value={address} onChange={(event) => setAddress(event.target.value)} required /></div><h2>Payment method</h2><div className="payment-method-choice"><strong>Demo card payment</strong><span>Simulated payment for coursework demonstration. No real card details are collected.</span></div><button className="button-primary" type="submit" disabled={busy || !cart?.items?.length}>{busy ? 'Creating order…' : 'Place order'}</button></form><aside className="card cart-summary"><h2>Order total</h2>{cart?.items?.map((item) => <div className="summary-row" key={item.id}><span>{item.product.name} × {item.quantity}</span><span>RM {Number(item.line_total).toFixed(2)}</span></div>)}<div className="summary-row summary-total"><span>Total</span><strong>RM {Number(cart?.total ?? 0).toFixed(2)}</strong></div></aside></div> : <div className="card payment-confirm"><p className="eyebrow">ORDER #{order.id}</p><h2>Confirm your demo payment</h2><p>Amount due: <strong>RM {Number(order.total_amount).toFixed(2)}</strong></p><p className="muted">Your cart has been converted into an order. Stock will only be deducted after successful payment.</p><button className="button-primary" onClick={pay} disabled={busy}>{busy ? 'Processing payment…' : 'Confirm demo payment'}</button></div>}
    </section>
  );
}
