/**
 * App.jsx – app shell: navigation bar, page routes and footer.
 *
 * Each member plugs their module in by adding ONE import, ONE <NavLink> and
 * ONE <Route> in their own marked line below. Do not edit other members' lines.
 *
 * Author: Syed Muhammad Haidar
 */
import { BrowserRouter, NavLink, Route, Routes } from 'react-router-dom';
import HomePage from './pages/home-page';
import NotFoundPage from './pages/not-found-page';
// --- Category (Haidar): import CategoryPage from './pages/category-page';
// --- Product (Afif): import ProductPage from './pages/product-page';
// --- Customer (Rayyan): import CustomerPage from './pages/customer-page';
// --- Inventory (Thayyib): import InventoryPage from './pages/inventory-page';

const CURRENT_YEAR = new Date().getFullYear();

export default function App() {
  return (
    <BrowserRouter>
      <header className="site-header">
        <div className="container header-inner">
          <NavLink to="/" className="brand">ChupapiProtein</NavLink>
          <nav className="main-nav" aria-label="Main navigation">
            <NavLink to="/" end>Home</NavLink>
            {/* --- Category (Haidar):   <NavLink to="/admin/categories">Categories</NavLink> */}
            {/* --- Product (Afif):      <NavLink to="/admin/products">Products</NavLink> */}
            {/* --- Customer (Rayyan):   <NavLink to="/admin/customers">Customers</NavLink> */}
            {/* --- Inventory (Thayyib): <NavLink to="/admin/inventory">Inventory</NavLink> */}
          </nav>
        </div>
      </header>

      <main className="container page">
        <Routes>
          <Route path="/" element={<HomePage />} />
          {/* --- Category (Haidar):   <Route path="/admin/categories" element={<CategoryPage />} /> */}
          {/* --- Product (Afif):      <Route path="/admin/products" element={<ProductPage />} /> */}
          {/* --- Customer (Rayyan):   <Route path="/admin/customers" element={<CustomerPage />} /> */}
          {/* --- Inventory (Thayyib): <Route path="/admin/inventory" element={<InventoryPage />} /> */}
          <Route path="*" element={<NotFoundPage />} />
        </Routes>
      </main>

      <footer className="site-footer">
        &copy; {CURRENT_YEAR} <span>ChupapiProtein</span> &middot; CSEB5223 Group 01B
      </footer>
    </BrowserRouter>
  );
}
