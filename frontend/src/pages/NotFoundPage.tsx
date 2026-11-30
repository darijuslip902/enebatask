import { LuGamepad2 } from 'react-icons/lu';
import { useTitle } from '../hooks';
import { Link } from '../router';
import { EmptyState } from '../components/StateViews';

export function NotFoundPage() {
  useTitle('Page not found');
  return (
    <div className="container">
      <EmptyState icon={<LuGamepad2 />} title="Page not found">
        <p className="muted">The page you are looking for does not exist.</p>
        <Link to="/" className="btn btn--primary">Back to homepage</Link>
      </EmptyState>
    </div>
  );
}
