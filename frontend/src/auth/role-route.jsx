import { Navigate } from 'react-router-dom';
import { useAuth } from './auth-context';

export default function RoleRoute({ role, children }) {
  const { user } = useAuth();
  if (!user) return <Navigate to="/login" replace />;
  if (user.role !== role) return <Navigate to={user.role === 'admin' ? '/admin/products' : '/shop'} replace />;
  return children;
}
