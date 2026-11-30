import type { ReactNode } from 'react';
import { LuCircleAlert, LuLoaderCircle, LuRefreshCw } from 'react-icons/lu';

export function Spinner({ label = 'Loading...' }: { label?: string }) {
  return (
    <div className="state state--loading" role="status">
      <LuLoaderCircle className="spin" /> <span>{label}</span>
    </div>
  );
}

export function ErrorState({ message, onRetry }: { message: string; onRetry?: () => void }) {
  return (
    <div className="state state--error" role="alert">
      <LuCircleAlert className="state__icon" />
      <p>{message}</p>
      {onRetry && (
        <button className="btn btn--ghost" onClick={onRetry}>
          <LuRefreshCw /> Try again
        </button>
      )}
    </div>
  );
}

export function EmptyState({ icon, title, children }: { icon: ReactNode; title: string; children?: ReactNode }) {
  return (
    <div className="state state--empty">
      <div className="state__icon">{icon}</div>
      <h2>{title}</h2>
      {children}
    </div>
  );
}
