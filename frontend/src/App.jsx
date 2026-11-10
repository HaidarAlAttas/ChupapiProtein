import { BrowserRouter, NavLink, Route, Routes } from 'react-router-dom';
import HomePage from './pages/home-page';
import NotFoundPage from './pages/not-found-page';
import CustomerPage from './pages/customer-pages';
import CategoryPage from './pages/category-page'; // --- Category (Haidar)
import ProductPage from './pages/product-page';   // --- Product (Afif)
import InventoryPage from './pages/inventory-page'; // --- Inventory (Rayyan)

const CURRENT_YEAR = new Date().getFullYear();

export default function App() {
  return (
    <BrowserRouter>
      <header className="site-header">
        <div className="container header-inner">
          <NavLink to="/" className="brand">ChupapiProtein</NavLink>
          <nav className="main-nav" aria-label="Main navigation">
            <NavLink to="/" end>Home</NavLink>
            <NavLink to="/admin/categories">Categories</NavLink> {/* --- Category (Haidar) */}
            <NavLink to="/admin/products">Products</NavLink>     {/* --- Product (Afif) */}
            <NavLink to="/admin/customers">Customers</NavLink>
            <NavLink to="/admin/inventory">Inventory</NavLink>   {/* --- Inventory (Rayyan) */}
          </nav>
        </div>
      </header>

      <main className="container page">
        <Routes>
          <Route path="/" element={<HomePage />} />
          <Route path="/admin/categories" element={<CategoryPage />} /> {/* --- Category (Haidar) */}
          <Route path="/admin/products" element={<ProductPage />} />       {/* --- Product (Afif) - FIXED */}
          <Route path="/admin/customers" element={<CustomerPage />} />
          <Route path="/admin/inventory" element={<InventoryPage />} />   {/* --- Inventory (Rayyan) */}
          <Route path="*" element={<NotFoundPage />} />
        </Routes>
      </main>

      <footer className="site-footer">
        &copy; {CURRENT_YEAR} <span>ChupapiProtein</span> &middot; CSEB5223 Group 01B
      </footer>
    </BrowserRouter>
  );
}