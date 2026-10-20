/**
 * api-client.js – shared HTTP client used by every module to call the Laravel API.
 *
 * Requests go to "/api" on the React dev server, which forwards them to the Laravel
 * API (see vite.config.js). Override with VITE_API_BASE_URL in frontend/.env.
 *
 * Author: Syed Muhammad Haidar
 */
import axios from 'axios';

const apiClient = axios.create({
  baseURL: import.meta.env.VITE_API_BASE_URL ?? '/api',
  headers: { Accept: 'application/json' },
  timeout: 10000,
});

/** Turn any API error into one readable message for the page. */
export function getErrorMessage(error, fallback = 'Something went wrong. Please try again.') {
  if (error.code === 'ECONNABORTED') return 'The server took too long to respond.';

  const data = error.response?.data;
  if (data?.message) return data.message;

  // No answer at all, or the dev server proxy could not reach Laravel (non-JSON 5xx)
  const isJson = data !== null && typeof data === 'object';
  if (!error.response || (error.response.status >= 500 && !isJson)) {
    return 'Cannot reach the API. Is "php artisan serve" running in backend/?';
  }
  return fallback;
}

export default apiClient;
