/**
 * not-found-page.jsx – shown for any address that has no route.
 * Author: Syed Muhammad Haidar
 */
import { Link } from 'react-router-dom';

export default function NotFoundPage() {
  return (
    <section className="card">
      <h1>Page not found</h1>
      <p>The page you are looking for does not exist.</p>
      <Link to="/" className="button-primary">Back to home</Link>
    </section>
  );
}
