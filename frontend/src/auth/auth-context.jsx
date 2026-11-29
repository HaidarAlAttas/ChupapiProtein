/** Shared customer/admin authentication state using Laravel Sanctum bearer tokens. */
import { createContext, useContext, useMemo, useState } from 'react';
import apiClient from '../api/api-client';

const AuthContext = createContext(null);
const STORAGE_KEY = 'chupapiprotein.session';

function readStoredSession() {
  try {
    const saved = localStorage.getItem(STORAGE_KEY);
    return saved ? JSON.parse(saved) : null;
  } catch {
    localStorage.removeItem(STORAGE_KEY);
    return null;
  }
}

export function AuthProvider({ children }) {
  const [session, setSession] = useState(readStoredSession);

  const saveSession = (data) => {
    const next = { token: data.token, user: data.user };
    localStorage.setItem(STORAGE_KEY, JSON.stringify(next));
    setSession(next);
  };

  const login = async (credentials) => {
    const response = await apiClient.post('/auth/login', credentials);
    saveSession(response.data);
    return response.data.user;
  };

  const register = async (details) => {
    const response = await apiClient.post('/auth/register', details);
    saveSession(response.data);
    return response.data.user;
  };

  const logout = async () => {
    try {
      if (session?.token) await apiClient.post('/auth/logout');
    } finally {
      localStorage.removeItem(STORAGE_KEY);
      setSession(null);
    }
  };

  const value = useMemo(() => ({
    user: session?.user ?? null,
    token: session?.token ?? null,
    login,
    register,
    logout,
  }), [session]);

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

export function useAuth() {
  const context = useContext(AuthContext);
  if (!context) throw new Error('useAuth must be used inside AuthProvider.');
  return context;
}

export const getStoredSession = readStoredSession;
