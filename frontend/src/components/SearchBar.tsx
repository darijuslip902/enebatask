import { useEffect, useRef, useState, type FormEvent, type KeyboardEvent } from 'react';
import { LuSearch, LuX } from 'react-icons/lu';
import { api } from '../services/api';
import { navigate, useLocation } from '../router';
import type { ProductSummary } from '../types';
import { formatPrice } from '../utils';
import { GameImage } from './GameImage';

/**
 * Global search in the header. While typing it shows up to 6 suggestions
 * (the backend handles typos), Enter opens the full /search results page.
 */
export function SearchBar() {
  const { pathname, search } = useLocation();
  const [query, setQuery] = useState('');
  const [results, setResults] = useState<ProductSummary[]>([]);
  const [open, setOpen] = useState(false);
  const [active, setActive] = useState(-1);
  const boxRef = useRef<HTMLDivElement>(null);

  // Show the current query on the search page; start empty everywhere else.
  useEffect(() => {
    setQuery(pathname === '/search' ? new URLSearchParams(search).get('q') ?? '' : '');
    setOpen(false);
  }, [pathname, search]);

  // Debounce: wait 200 ms after the last key press before asking the server.
  useEffect(() => {
    const q = query.trim();
    if (q.length < 2) {
      setResults([]);
      return;
    }
    const timer = setTimeout(() => {
      api.products(new URLSearchParams({ q, per_page: '6' }))
        .then((res) => setResults(res.items))
        .catch(() => setResults([]));
    }, 200);
    return () => clearTimeout(timer);
  }, [query]);

  // Close the dropdown when clicking elsewhere.
  useEffect(() => {
    const onClick = (e: MouseEvent) => {
      if (!boxRef.current?.contains(e.target as Node)) setOpen(false);
    };
    document.addEventListener('mousedown', onClick);
    return () => document.removeEventListener('mousedown', onClick);
  }, []);

  const submit = (event: FormEvent) => {
    event.preventDefault();
    setOpen(false);
    if (active >= 0 && results[active]) {
      navigate(`/product/${results[active].slug}`);
      setQuery('');
    } else if (query.trim()) {
      navigate(`/search?q=${encodeURIComponent(query.trim())}`);
    }
  };

  const onKeyDown = (e: KeyboardEvent<HTMLInputElement>) => {
    if (e.key === 'ArrowDown') {
      e.preventDefault();
      setActive((a) => Math.min(a + 1, results.length - 1));
    } else if (e.key === 'ArrowUp') {
      e.preventDefault();
      setActive((a) => Math.max(a - 1, -1));
    } else if (e.key === 'Escape') {
      setOpen(false);
    }
  };

  return (
    <div className="search" ref={boxRef}>
      <form onSubmit={submit} role="search">
        <LuSearch className="search__icon" aria-hidden="true" />
        <input
          type="search"
          className="search__input"
          placeholder="Search for games, e.g. Witcher"
          value={query}
          aria-label="Search games"
          onChange={(e) => {
            setQuery(e.target.value);
            setOpen(true);
            setActive(-1);
          }}
          onFocus={() => setOpen(true)}
          onKeyDown={onKeyDown}
        />
        {query && (
          <button type="button" className="search__clear" aria-label="Clear search" onClick={() => { setQuery(''); setResults([]); }}>
            <LuX />
          </button>
        )}
      </form>

      {open && query.trim().length >= 2 && (
        <div className="search__dropdown">
          {results.length === 0 ? (
            <div className="search__empty">No games found for "{query.trim()}"</div>
          ) : (
            <>
              {results.map((p, i) => (
                <button
                  key={p.id}
                  className={`search__result ${i === active ? 'is-active' : ''}`}
                  onMouseEnter={() => setActive(i)}
                  onClick={() => {
                    setOpen(false);
                    setQuery('');
                    navigate(`/product/${p.slug}`);
                  }}
                >
                  <GameImage src={p.cover_url} name={p.name} className="search__thumb" />
                  <span className="search__name">
                    {p.name}
                    <small>{p.platform} · {p.region}</small>
                  </span>
                  <span className="search__price">{p.price_cents !== null ? formatPrice(p.price_cents) : 'Sold out'}</span>
                </button>
              ))}
              <button
                className="search__all"
                onClick={() => {
                  setOpen(false);
                  navigate(`/search?q=${encodeURIComponent(query.trim())}`);
                }}
              >See all results for "{query.trim()}"</button>
            </>
          )}
        </div>
      )}
    </div>
  );
}
