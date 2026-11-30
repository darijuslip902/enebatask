// All communication with the PHP backend goes through this file.
import type { Banner, FilterOptions, OfferLookup, Order, ProductDetails, ProductList, ProductSummary, User } from '../types';

declare const __API_BASE__: string; // set at build time; '' = same domain

export class ApiError extends Error {
  constructor(public status: number, message: string, public data: Record<string, unknown> = {}) {
    super(message);
  }
}

async function request<T>(path: string, options: { method?: 'GET' | 'POST'; body?: unknown } = {}): Promise<T> {
  let response: Response;
  try {
    response = await fetch(__API_BASE__ + path, {
      method: options.method ?? 'GET',
      credentials: 'include', // send the HttpOnly session cookie
      headers: options.body !== undefined ? { 'Content-Type': 'application/json' } : {},
      body: options.body !== undefined ? JSON.stringify(options.body) : undefined,
    });
  } catch {
    throw new ApiError(0, 'Cannot reach the server. Check your connection and try again.');
  }
  const data = await response.json().catch(() => ({}));
  if (!response.ok) {
    throw new ApiError(response.status, data.error ?? 'Something went wrong.', data);
  }
  return data as T;
}

type Items<T> = { items: T[] };

export const api = {
  // Homepage - one request per block
  banners: () => request<Items<Banner>>('/api/home/banners'),
  bestsellers: () => request<Items<ProductSummary>>('/api/home/bestsellers'),
  deals: () => request<Items<ProductSummary>>('/api/home/deals'),
  featured: () => request<Items<ProductSummary>>('/api/home/featured'),

  // Catalog
  products: (params: URLSearchParams) => request<ProductList>('/api/products?' + params.toString()),
  filters: () => request<FilterOptions>('/api/products/filters'),
  product: (slug: string) => request<ProductDetails>('/api/products/' + encodeURIComponent(slug)),
  offers: (ids: number[]) => request<Items<OfferLookup>>('/api/offers?ids=' + ids.join(',')),

  // Auth
  me: () => request<{ user: User | null }>('/api/auth/me'),
  login: (email: string, password: string) => request<{ user: User }>('/api/auth/login', { method: 'POST', body: { email, password } }),
  register: (name: string, email: string, password: string) =>
    request<{ user: User }>('/api/auth/register', { method: 'POST', body: { name, email, password } }),
  logout: () => request<{ ok: boolean }>('/api/auth/logout', { method: 'POST', body: {} }),

  // Checkout & orders
  checkout: (items: { offer_id: number; quantity: number }[], idempotencyKey: string, expectedTotalCents: number) =>
    request<{ order: Order; replayed: boolean }>('/api/checkout', {
      method: 'POST',
      body: { items, idempotency_key: idempotencyKey, expected_total_cents: expectedTotalCents },
    }),
  orders: () => request<Items<Order>>('/api/orders'),
  order: (id: string) => request<Order>('/api/orders/' + encodeURIComponent(id)),
};
