/**
 * api-client.js – shared HTTP client used by every module to call the Laravel API.
 * Requests go through the Vite /api proxy to avoid cross-origin configuration.
 * Author: Syed Muhammad Haidar
 */
import axios from 'axios';

const apiClient = axios.create({
  baseURL: import.meta.env.VITE_API_BASE_URL ?? '/api',
  headers: { Accept: 'application/json' },
  timeout: 10000,
});

// Attach the current Sanctum token when a user has signed in.
apiClient.interceptors.request.use((config) => {
  try {
    const saved = localStorage.getItem('chupapiprotein.session');
    const token = saved ? JSON.parse(saved)?.token : null;
    if (token) config.headers.Authorization = `Bearer ${token}`;
  } catch {
    localStorage.removeItem('chupapiprotein.session');
  }
  return config;
});

/** Turn any API error into one readable message for the page. */
export function getErrorMessage(error, fallback = 'Something went wrong. Please try again.') {
  if (error.code === 'ECONNABORTED') return 'The server took too long to respond.';
  const data = error.response?.data;
  if (data?.errors) return Object.values(data.errors).flat()[0] ?? fallback;
  if (data?.message) return data.message;
  const isJson = data !== null && typeof data === 'object';
  if (!error.response || (error.response.status >= 500 && !isJson)) {
    return 'Cannot reach the API. Is "php artisan serve" running in backend/?';
  }
  return fallback;
}

export default apiClient;
