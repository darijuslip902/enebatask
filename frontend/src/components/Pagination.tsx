import { LuChevronLeft, LuChevronRight } from 'react-icons/lu';

export function Pagination({ page, totalPages, onChange }: { page: number; totalPages: number; onChange: (page: number) => void }) {
  if (totalPages <= 1) return null;
  const pages = Array.from({ length: totalPages }, (_, i) => i + 1);
  return (
    <nav className="pagination" aria-label="Pages">
      <button className="pagination__btn" disabled={page <= 1} onClick={() => onChange(page - 1)} aria-label="Previous page">
        <LuChevronLeft />
      </button>
      {pages.map((p) => (
        <button key={p} className={`pagination__btn ${p === page ? 'is-active' : ''}`} onClick={() => onChange(p)} aria-current={p === page ? 'page' : undefined}>
          {p}
        </button>
      ))}
      <button className="pagination__btn" disabled={page >= totalPages} onClick={() => onChange(page + 1)} aria-label="Next page">
        <LuChevronRight />
      </button>
    </nav>
  );
}
