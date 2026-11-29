import { BrowserRouter, NavLink, Route, Routes, useNavigate } from 'react-router-dom';
import HomePage from './pages/home-page';
import NotFoundPage from './pages/not-found-page';
import CustomerPage from './pages/customer-pages';
import CategoryPage from './pages/category-page';
import ProductPage from './pages/product-page';
import InventoryPage from './pages/inventory-page';
import CataloguePage from './pages/catalogue-page';
import ProductDetailPage from './pages/product-detail-page';
import CartPage from './pages/cart-page';
import CheckoutPage from './pages/checkout-page';
import OrdersPage from './pages/orders-page';
import { LoginPage, RegisterPage } from './auth/auth-pages';
import RoleRoute from './auth/role-route';
import { useAuth } from './auth/auth-context';

const CURRENT_YEAR = new Date().getFullYear();

function SiteHeader() {
  const { user, logout } = useAuth();
  const navigate = useNavigate();

  const handleLogout = async () => {
    try {
      await logout();
    } finally {
      navigate('/', { replace: true });
    }
  };

  return (
    <header className="site-header">
      <div className="container header-inner">
        <NavLink to="/" className="brand">ChupapiProtein</NavLink>
        <nav className="main-nav" aria-label="Main navigation">
          <NavLink to="/" end>Home</NavLink>
          {user?.role === 'admin' && <>
            <NavLink to="/admin/categories">Categories</NavLink>
            <NavLink to="/admin/products">Products</NavLink>
            <NavLink to="/admin/customers">Customers</NavLink>
            <NavLink to="/admin/inventory">Inventory</NavLink>
          </>}
          {user?.role === 'customer' && <>
            <NavLink to="/shop">Shop</NavLink>
            <NavLink to="/cart">Cart</NavLink>
            <NavLink to="/orders">My orders</NavLink>
          </>}
          {!user && <>
            <NavLink to="/login">Sign in</NavLink>
            <NavLink to="/register">Register</NavLink>
          </>}
          {user && <button type="button" className="nav-logout" onClick={handleLogout}>Log out</button>}
        </nav>
      </div>
    </header>
  );
}

export default function App() {
  return (
    <BrowserRouter>
      <SiteHeader />
      <main className="container page">
        <Routes>
          <Route path="/" element={<HomePage />} />
          <Route path="/login" element={<LoginPage />} />
          <Route path="/register" element={<RegisterPage />} />

          <Route path="/shop" element={<RoleRoute role="customer"><CataloguePage /></RoleRoute>} />
          <Route path="/shop/products/:id" element={<RoleRoute role="customer"><ProductDetailPage /></RoleRoute>} />
          <Route path="/cart" element={<RoleRoute role="customer"><CartPage /></RoleRoute>} />
          <Route path="/checkout" element={<RoleRoute role="customer"><CheckoutPage /></RoleRoute>} />
          <Route path="/orders" element={<RoleRoute role="customer"><OrdersPage /></RoleRoute>} />

          <Route path="/admin/categories" element={<RoleRoute role="admin"><CategoryPage /></RoleRoute>} />
          <Route path="/admin/products" element={<RoleRoute role="admin"><ProductPage /></RoleRoute>} />
          <Route path="/admin/customers" element={<RoleRoute role="admin"><CustomerPage /></RoleRoute>} />
          <Route path="/admin/inventory" element={<RoleRoute role="admin"><InventoryPage /></RoleRoute>} />
          <Route path="*" element={<NotFoundPage />} />
        </Routes>
      </main>
      <footer className="site-footer">
        &copy; {CURRENT_YEAR} <span>ChupapiProtein</span> &middot; CSEB5223 Group 01B
      </footer>
    </BrowserRouter>
  );
}
