/**
 * home-page.jsx – landing page that also checks the connection to the Laravel API
 * and the PostgreSQL database (GET /api/health).
 *
 * Author: Syed Muhammad Haidar
 */
import { useEffect, useState } from 'react';
import apiClient, { getErrorMessage } from '../api/api-client';

const CATEGORIES = [
  'Protein Powders',
  'Protein Bars & Snacks',
  'Pre-Workout',
  'Mass Gainers',
  'Recovery & Health',
  'Accessories',
];

/** Ask the API whether it and the database are running. Never throws. */
async function requestHealth() {
  try {
    const response = await apiClient.get('/health');
    return { data: response.data, message: '' };
  } catch (requestError) {
    const data = requestError.response?.data;
    // The API answered with its own status (e.g. database down): show that instead
    if (data?.app) return { data, message: '' };
    return { data: null, message: getErrorMessage(requestError) };
  }
}

export default function HomePage() {
  const [health, setHealth] = useState(null);
  const [error, setError] = useState('');
  const [loading, setLoading] = useState(true);

  // Show the result of a health check on the page
  const showResult = ({ data, message }) => {
    setHealth(data);
    setError(message);
    setLoading(false);
  };

  // "Check again" button: show the checking state, then ask again
  const checkAgain = () => {
    setLoading(true);
    setError('');
    requestHealth().then(showResult);
  };

  // Check once when the page opens (ignore the answer if the page has closed)
  useEffect(() => {
    let active = true;
    requestHealth().then((result) => {
      if (active) showResult(result);
    });
    return () => {
      active = false;
    };
  }, []);

  const databaseConnected = health?.database?.connected === true;

  return (
    <>
      <section className="hero">
        <h1>Fuel your training with ChupapiProtein</h1>
        <p>
          Protein powders, bars and fitness supplements from your local shop,
          ordered online and tracked until they reach you.
        </p>
        <ul className="category-chips" aria-label="Product categories">
          {CATEGORIES.map((category) => (
            <li key={category}>{category}</li>
          ))}
        </ul>
      </section>

      <section className="card status-card" aria-live="polite">
        <div className="status-header">
          <h2>System status</h2>
          <button type="button" className="button-secondary" onClick={checkAgain} disabled={loading}>
            {loading ? 'Checking…' : 'Check again'}
          </button>
        </div>

        <dl className="status-list">
          <div>
            <dt>Laravel API</dt>
            <dd>
              <StatusBadge loading={loading} ok={Boolean(health)} okText="Connected" failText="Not reachable" />
              {health?.laravel && <span className="muted"> Laravel {health.laravel}</span>}
            </dd>
          </div>
          <div>
            <dt>Database</dt>
            <dd>
              <StatusBadge loading={loading} ok={databaseConnected} okText="Connected" failText="Not connected" />
              {databaseConnected && (
                <span className="muted"> {health.database.driver} &middot; {health.database.name}</span>
              )}
            </dd>
          </div>
        </dl>

        {!loading && error && <p className="message message-error">{error}</p>}
        {!loading && !error && health?.database?.message && (
          <p className="message message-error">{health.database.message}</p>
        )}
      </section>
    </>
  );
}

/** Small coloured label showing checking / connected / failed. */
function StatusBadge({ loading, ok, okText, failText }) {
  if (loading) return <span className="badge badge-pending">Checking…</span>;
  return <span className={`badge ${ok ? 'badge-ok' : 'badge-fail'}`}>{ok ? okText : failText}</span>;
}
