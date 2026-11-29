import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import apiClient, { getErrorMessage } from '../api/api-client';

export default function CartPage() {
  const [cart, setCart] = useState({ items: [], total: 0, item_count: 0 });
  const [quantities, setQuantities] = useState({});
  const [message, setMessage] = useState('');

  const loadCart = async () => {
    try {
      const response = await apiClient.get('/cart');
      const data = response.data.data;
      setCart(data);
      setQuantities(Object.fromEntries(data.items.map((item) => [item.id, item.quantity])));
    } catch (error) { setMessage(getErrorMessage(error)); }
  };

  useEffect(() => { loadCart(); }, []);

  const updateItem = async (item) => {
    try {
      const response = await apiClient.put(`/cart/items/${item.id}`, { quantity: Number(quantities[item.id]) });
      setCart(response.data.data);
      setMessage('Cart quantity updated.');
    } catch (error) { setMessage(getErrorMessage(error)); }
  };

  const removeItem = async (item) => {
    try {
      const response = await apiClient.delete(`/cart/items/${item.id}`);
      setCart(response.data.data);
      setMessage('Product removed from cart.');
    } catch (error) { setMessage(getErrorMessage(error)); }
  };

  return (
    <section>
      <p className="eyebrow">YOUR SELECTION</p><h1>Shopping cart</h1>
      {message && <p className="message message-info">{message}</p>}
      {cart.items.length === 0 ? <div className="card empty-state"><h2>Your cart is empty</h2><p className="muted">Browse the catalogue and add a product to get started.</p><Link className="button-primary" to="/shop">Browse products</Link></div> : (
        <div className="cart-layout">
          <div className="card cart-lines">
            {cart.items.map((item) => <div className="cart-line" key={item.id}>
              <div className="cart-product-image">{item.product.image_url ? <img src={item.product.image_url} alt={item.product.name} onError={(event) => { event.currentTarget.onerror = null; event.currentTarget.src = '/images/supplement-placeholder.svg'; }} /> : <span>CP</span>}</div>
              <div className="cart-line-main"><h3>{item.product.name}</h3><p className="muted">{item.product.brand}</p><strong>RM {Number(item.line_total).toFixed(2)}</strong></div>
              <div className="cart-line-actions"><input aria-label={`Quantity for ${item.product.name}`} type="number" min="1" max="100" value={quantities[item.id] ?? item.quantity} onChange={(event) => setQuantities({ ...quantities, [item.id]: event.target.value })} /><button className="button-secondary" onClick={() => updateItem(item)}>Update</button><button className="button-danger" onClick={() => removeItem(item)}>Remove</button></div>
            </div>)}
          </div>
          <aside className="card cart-summary"><p className="eyebrow">ORDER SUMMARY</p><div className="summary-row"><span>Items</span><span>{cart.item_count}</span></div><div className="summary-row summary-total"><span>Total</span><strong>RM {Number(cart.total).toFixed(2)}</strong></div><Link className="button-primary checkout-link" to="/checkout">Proceed to checkout</Link><Link className="text-link" to="/shop">Continue shopping</Link></aside>
        </div>
      )}
    </section>
  );
}
