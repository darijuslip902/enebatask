import { useEffect, type ReactNode } from 'react';
import { useAuth } from '../context/AuthContext';
import { navigate, useLocation } from '../router';
import { Spinner } from './StateViews';

/**
 * Wraps pages that need a signed-in user (checkout, orders).
 * This is only for a nice user experience - the real protection is on the server,
 * which answers 401 to any protected request without a valid session.
 */
export function RequireAuth({ children }: { children: ReactNode }) {
  const { user, loading } = useAuth();
  const { pathname, search } = useLocation();

  useEffect(() => {
    if (!loading && !user) {
      navigate(`/login?redirect=${encodeURIComponent(pathname + search)}`, { replace: true });
    }
  }, [loading, user, pathname, search]);

  if (loading || !user) return <Spinner label="Checking your session..." />;
  return <>{children}</>;
}
