import { useEffect, useState, type FormEvent } from 'react';
import { LuSearchX, LuSlidersHorizontal, LuX } from 'react-icons/lu';
import { api } from '../services/api';
import { useApi, useTitle } from '../hooks';
import { useSearchParams } from '../router';
import { ProductGrid } from '../components/ProductCard';
import { EmptyState, ErrorState } from '../components/StateViews';
import { Pagination } from '../components/Pagination';
import { PlatformIcon } from '../components/PlatformIcon';

const SORT_OPTIONS = [
  { value: 'popularity', label: 'Most popular' },
  { value: 'price_asc', label: 'Price: low to high' },
  { value: 'price_desc', label: 'Price: high to low' },
  { value: 'newest', label: 'Newest releases' },
  { value: 'name', label: 'Name A-Z' },
];

/**
 * Store (/store) and search results (/search) share this page.
 * Every filter lives in the URL (?platform=Steam&region=Europe&sort=price_asc),
 * so filtered pages can be refreshed, bookmarked and shared.
 */
export function CatalogPage({ mode }: { mode: 'store' | 'search' }) {
  const [params, setParams] = useSearchParams();
  const q = params.get('q') ?? '';
  useTitle(mode === 'search' ? `Search: ${q}` : 'Store');

  const filters = useApi(api.filters, 'filters');
  const query = new URLSearchParams(params);
  if (!query.get('per_page')) query.set('per_page', '12');
  const list = useApi(() => api.products(query), query.toString());
  const [showFilters, setShowFilters] = useState(false);

  /** Change one URL parameter; going back to page 1 whenever a filter changes. */
  const update = (key: string, value: string | null) => {
    const next = new URLSearchParams(params);
    if (value) next.set(key, value);
    else next.delete(key);
    if (key !== 'page') next.delete('page');
    setParams(next);
  };

  const toggleValue = (key: string, value: string) => {
    const current = (params.get(key) ?? '').split(',').filter(Boolean);
    const next = current.includes(value) ? current.filter((v) => v !== value) : [...current, value];
    update(key, next.join(','));
  };

  const activeFilters = ['platform', 'region', 'genre'].flatMap((key) =>
    (params.get(key) ?? '').split(',').filter(Boolean).map((value) => ({ key, value })),
  );
  const hasPrice = params.get('min_price') || params.get('max_price');
  const clearAll = () => {
    const next = new URLSearchParams();
    if (q) next.set('q', q);
    setParams(next);
  };

  const sort = params.get('sort') ?? (q ? 'relevance' : 'popularity');
  const sortOptions = q ? [{ value: 'relevance', label: 'Best match' }, ...SORT_OPTIONS] : SORT_OPTIONS;

  return (
    <div className="container catalog">
      <div className="catalog__head">
        <div>
          <h1 className="page-title">{mode === 'search' ? (q ? <>Results for "<span className="hl">{q}</span>"</> : 'Search') : 'All games'}</h1>
          <p className="muted">
            {list.loading ? 'Searching...' : list.data ? `${list.data.total} ${list.data.total === 1 ? 'product' : 'products'} found` : ''}
          </p>
        </div>
        <div className="catalog__tools">
          <button className="btn btn--ghost catalog__filter-toggle" onClick={() => setShowFilters((s) => !s)}>
            <LuSlidersHorizontal /> Filters {activeFilters.length + (hasPrice ? 1 : 0) > 0 && `(${activeFilters.length + (hasPrice ? 1 : 0)})`}
          </button>
          <label className="select">
            <span>Sort by</span>
            <select value={sort} onChange={(e) => update('sort', e.target.value)}>
              {sortOptions.map((o) => <option key={o.value} value={o.value}>{o.label}</option>)}
            </select>
          </label>
        </div>
      </div>

      <div className="catalog__layout">
        <aside className={`filters ${showFilters ? 'is-open' : ''}`} aria-label="Filters">
          <div className="filters__header">
            <h2>Filters</h2>
            <button className="filters__close" onClick={() => setShowFilters(false)} aria-label="Close filters"><LuX /></button>
          </div>
          {mode === 'store' && <SearchWithin value={q} onSubmit={(v) => update('q', v)} />}
          {filters.error && <ErrorState message="Filters could not be loaded." onRetry={filters.reload} />}
          {filters.data && (
            <>
              <FilterGroup title="Platform" values={filters.data.platforms} selected={params.get('platform')} onToggle={(v) => toggleValue('platform', v)} icons />
              <FilterGroup title="Region" values={filters.data.regions} selected={params.get('region')} onToggle={(v) => toggleValue('region', v)} />
              <PriceFilter
                min={params.get('min_price') ?? ''}
                max={params.get('max_price') ?? ''}
                ceiling={Math.ceil(filters.data.price_max_cents / 100)}
                onApply={(min, max) => {
                  const next = new URLSearchParams(params);
                  min ? next.set('min_price', min) : next.delete('min_price');
                  max ? next.set('max_price', max) : next.delete('max_price');
                  next.delete('page');
                  setParams(next);
                }}
              />
              <FilterGroup title="Genre" values={filters.data.genres} selected={params.get('genre')} onToggle={(v) => toggleValue('genre', v)} />
              <label className="check">
                <input type="checkbox" checked={params.get('in_stock') === '1'} onChange={(e) => update('in_stock', e.target.checked ? '1' : null)} />
                <span>Only in stock</span>
              </label>
            </>
          )}
        </aside>

        <section className="catalog__results">
          {(activeFilters.length > 0 || hasPrice) && (
            <div className="active-filters">
              {activeFilters.map((f) => (
                <button key={f.key + f.value} className="tag" onClick={() => toggleValue(f.key, f.value)}>
                  {f.value} <LuX />
                </button>
              ))}
              {hasPrice && (
                <button className="tag" onClick={() => { const n = new URLSearchParams(params); n.delete('min_price'); n.delete('max_price'); setParams(n); }}>
                  €{params.get('min_price') || '0'} - €{params.get('max_price') || '∞'} <LuX />
                </button>
              )}
              <button className="link-button" onClick={clearAll}>Clear all</button>
            </div>
          )}

          {list.error ? (
            <ErrorState message={list.error} onRetry={list.reload} />
          ) : !list.loading && list.data?.items.length === 0 ? (
            <EmptyState icon={<LuSearchX />} title="No games match your search">
              <p className="muted">Try a different spelling, fewer words or remove some filters.</p>
              {(activeFilters.length > 0 || hasPrice) && <button className="btn btn--primary" onClick={clearAll}>Clear filters</button>}
            </EmptyState>
          ) : (
            <ProductGrid products={list.data?.items ?? []} loading={list.loading} skeletons={12} />
          )}

          {list.data && (
            <Pagination page={list.data.page} totalPages={list.data.total_pages} onChange={(p) => { update('page', String(p)); window.scrollTo(0, 0); }} />
          )}
        </section>
      </div>
    </div>
  );
}

function FilterGroup(props: { title: string; values: string[]; selected: string | null; onToggle: (value: string) => void; icons?: boolean }) {
  const selected = (props.selected ?? '').split(',');
  return (
    <fieldset className="filter-group">
      <legend>{props.title}</legend>
      {props.values.map((value) => (
        <label key={value} className="check">
          <input type="checkbox" checked={selected.includes(value)} onChange={() => props.onToggle(value)} />
          <span>{props.icons && <PlatformIcon platform={value} />} {value}</span>
        </label>
      ))}
    </fieldset>
  );
}

function PriceFilter({ min, max, ceiling, onApply }: { min: string; max: string; ceiling: number; onApply: (min: string, max: string) => void }) {
  const [from, setFrom] = useState(min);
  const [to, setTo] = useState(max);
  useEffect(() => { setFrom(min); setTo(max); }, [min, max]);

  const submit = (e: FormEvent) => {
    e.preventDefault();
    onApply(from, to);
  };
  return (
    <form className="filter-group price-filter" onSubmit={submit}>
      <span className="legend">Price (€)</span>
      <div className="price-filter__inputs">
        <input type="number" min="0" step="0.01" placeholder="Min" value={from} onChange={(e) => setFrom(e.target.value)} aria-label="Minimum price" />
        <span>-</span>
        <input type="number" min="0" step="0.01" placeholder={`Max ${ceiling}`} value={to} onChange={(e) => setTo(e.target.value)} aria-label="Maximum price" />
      </div>
      <button className="btn btn--ghost btn--small btn--block" type="submit">Apply price</button>
    </form>
  );
}

function SearchWithin({ value, onSubmit }: { value: string; onSubmit: (value: string) => void }) {
  const [text, setText] = useState(value);
  useEffect(() => setText(value), [value]);
  return (
    <form className="filter-group" onSubmit={(e) => { e.preventDefault(); onSubmit(text.trim()); }}>
      <span className="legend">Name</span>
      <input className="input" type="search" placeholder="Game name" value={text} onChange={(e) => setText(e.target.value)} aria-label="Filter by name" />
    </form>
  );
}
