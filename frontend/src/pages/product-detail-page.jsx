import { useEffect, useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import apiClient, { getErrorMessage } from '../api/api-client';

export default function ProductDetailPage() {
  const { id } = useParams();
  const [product, setProduct] = useState(null);
  const [quantity, setQuantity] = useState(1);
  const [message, setMessage] = useState('');
  const [busy, setBusy] = useState(false);

  useEffect(() => {
    apiClient.get(`/catalogue/products/${id}`).then((response) => setProduct(response.data))
      .catch((error) => setMessage(getErrorMessage(error, 'Product not found.')));
  }, [id]);

  const addToCart = async () => {
    setBusy(true);
    setMessage('');
    try {
      await apiClient.post('/cart/items', { product_id: product.id, quantity: Number(quantity) });
      setMessage('Product added to your shopping cart.');
    } catch (error) {
      setMessage(getErrorMessage(error));
    } finally {
      setBusy(false);
    }
  };

  if (message && !product) return <section className="card"><p className="message message-error">{message}</p><Link to="/shop">Back to catalogue</Link></section>;
  if (!product) return <p>Loading product details…</p>;

  const stock = product.inventory?.quantity ?? 0;
  return (
    <section>
      <p className="breadcrumb"><Link to="/shop">Catalogue</Link> / {product.name}</p>
      <div className="product-detail card">
        <div className="product-detail-image">{product.image_url ? <img src={product.image_url} alt={product.name} onError={(event) => { event.currentTarget.onerror = null; event.currentTarget.src = '/images/supplement-placeholder.svg'; }} /> : <div className="image-placeholder">CHUPAPI<span>PROTEIN</span></div>}</div>
        <div className="product-detail-info">
          <p className="eyebrow">{product.category?.name ?? 'SUPPLEMENT'}</p>
          <h1>{product.name}</h1><p className="muted">{product.brand}</p>
          <p className="detail-price">RM {Number(product.price).toFixed(2)}</p>
          <h3>Product description</h3><p>{product.description || 'No product description has been provided.'}</p>
          <p className={stock > 0 ? 'stock-available' : 'stock-unavailable'}>{stock > 0 ? `${stock} unit(s) available` : 'Currently out of stock'}</p>
          <div className="add-cart-row"><label htmlFor="product-quantity">Quantity</label><input id="product-quantity" type="number" min="1" max={Math.max(stock, 1)} value={quantity} onChange={(event) => setQuantity(event.target.value)} disabled={stock < 1} /><button className="button-primary" onClick={addToCart} disabled={busy || stock < 1}>{busy ? 'Adding…' : 'Add to cart'}</button></div>
          {message && <p className="message message-success">{message}</p>}
          <Link to="/cart" className="text-link">View shopping cart →</Link>
        </div>
      </div>
    </section>
  );
}
