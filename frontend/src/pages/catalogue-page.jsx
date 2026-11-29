import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import apiClient, { getErrorMessage } from '../api/api-client';

const money = (value) => `RM ${Number(value ?? 0).toFixed(2)}`;

export default function CataloguePage() {
  const [categories, setCategories] = useState([]);
  const [products, setProducts] = useState([]);
  const [categoryId, setCategoryId] = useState('');
  const [keyword, setKeyword] = useState('');
  const [message, setMessage] = useState('');
  const [busy, setBusy] = useState(false);

  const loadCatalogue = async (filter = {}) => {
    setBusy(true);
    setMessage('');
    try {
      const response = await apiClient.get('/catalogue/products', { params: filter });
      setProducts(Array.isArray(response.data) ? response.data : response.data.data ?? []);
      if (!response.data?.length && !response.data?.data?.length) setMessage('No products found for this selection.');
    } catch (error) {
      setMessage(getErrorMessage(error));
    } finally {
      setBusy(false);
    }
  };

  useEffect(() => {
    apiClient.get('/catalogue/categories').then((response) => {
      setCategories(response.data.data ?? response.data);
    }).catch((error) => setMessage(getErrorMessage(error)));
    loadCatalogue();
  }, []);

  const submitSearch = (event) => {
    event.preventDefault();
    const params = {};
    if (keyword.trim()) params.keyword = keyword.trim();
    if (categoryId) params.category_id = categoryId;
    loadCatalogue(params);
  };

  return (
    <section>
      <div className="shop-hero">
        <div><p className="eyebrow">TRAIN WELL. RECOVER BETTER.</p><h1>Shop supplements</h1><p>Find protein, performance and recovery essentials for your training goals.</p></div>
        <div className="shop-hero-mark">CP<span>+</span></div>
      </div>
      <form className="catalogue-filters card" onSubmit={submitSearch}>
        <input aria-label="Search products" placeholder="Search by product or brand" value={keyword} onChange={(event) => setKeyword(event.target.value)} />
        <select aria-label="Filter by category" value={categoryId} onChange={(event) => setCategoryId(event.target.value)}>
          <option value="">All categories</option>
          {categories.map((category) => <option key={category.id} value={category.id}>{category.name}</option>)}
        </select>
        <button className="button-primary" type="submit">Search</button>
        <button className="button-secondary" type="button" onClick={() => { setKeyword(''); setCategoryId(''); loadCatalogue(); }}>Clear</button>
      </form>
      {message && <p className="message message-error">{message}</p>}
      <div className="section-heading"><div><p className="eyebrow">THE STORE</p><h2>Available products</h2></div><span className="muted">{busy ? 'Loading…' : `${products.length} product(s)`}</span></div>
      <div className="product-grid">
        {products.map((product) => (
          <article className="product-card" key={product.id}>
            <Link to={`/shop/products/${product.id}`} className="product-card-image">
              {product.image_url ? <img src={product.image_url} alt={product.name} onError={(event) => { event.currentTarget.onerror = null; event.currentTarget.src = '/images/supplement-placeholder.svg'; }} /> : <div className="image-placeholder">CHUPAPI<span>PROTEIN</span></div>}
            </Link>
            <div className="product-card-content">
              <span className="product-category">{product.category?.name ?? 'Supplement'}</span>
              <h3><Link to={`/shop/products/${product.id}`}>{product.name}</Link></h3>
              <p className="muted">{product.brand}</p>
              <div className="product-card-bottom"><strong>{money(product.price)}</strong><Link className="text-link" to={`/shop/products/${product.id}`}>View details →</Link></div>
            </div>
          </article>
        ))}
      </div>
    </section>
  );
}
