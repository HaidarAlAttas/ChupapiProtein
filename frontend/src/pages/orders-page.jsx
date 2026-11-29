import { useEffect, useState } from 'react';
import apiClient, { getErrorMessage } from '../api/api-client';

export default function OrdersPage() {
  const [orders, setOrders] = useState([]);
  const [message, setMessage] = useState('');
  useEffect(() => { apiClient.get('/orders').then((response) => setOrders(response.data.data)).catch((error) => setMessage(getErrorMessage(error))); }, []);
  return <section><p className="eyebrow">PURCHASE HISTORY</p><h1>My orders</h1>{message && <p className="message message-error">{message}</p>}{orders.length === 0 ? <div className="card empty-state"><h2>No orders yet</h2><p>Your completed purchases will appear here.</p></div> : <div className="card table-wrapper"><table className="data-table"><thead><tr><th>Order</th><th>Date</th><th>Total</th><th>Order status</th><th>Payment</th></tr></thead><tbody>{orders.map((order) => <tr key={order.id}><td>#{order.id}</td><td>{new Date(order.created_at).toLocaleString()}</td><td>RM {Number(order.total_amount).toFixed(2)}</td><td>{order.status}</td><td>{order.payment?.status ?? '-'}</td></tr>)}</tbody></table></div>}</section>;
}
