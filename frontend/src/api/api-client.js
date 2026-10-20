/**
 * api-client.js – shared HTTP client used by every module to call the Laravel API.
 *
 * The base URL comes from VITE_API_BASE_URL in frontend/.env, and falls back to the
 * default `php artisan serve` address.
 *
 * Author: Syed Muhammad Haidar
 */
import axios from 'axios';

const apiClient = axios.create({
  baseURL: import.meta.env.VITE_API_BASE_URL ?? 'http://127.0.0.1:8000/api',
  headers: { Accept: 'application/json' },
  timeout: 10000,
});

/** Turn any API error into one readable message for the page. */
export function getErrorMessage(error, fallback = 'Something went wrong. Please try again.') {
  if (error.response?.data?.message) return error.response.data.message;
  if (error.code === 'ECONNABORTED') return 'The server took too long to respond.';
  if (!error.response) return 'Cannot reach the API. Is "php artisan serve" running?';
  return fallback;
}

export default apiClient;
