// Shapes of the JSON returned by the PHP API.

export interface ProductSummary {
  id: number;
  slug: string;
  name: string;
  cover_url: string | null;
  platform: string;
  region: string;
  genre: string;
  reference_price_cents: number;
  price_cents: number | null; // lowest in-stock offer; null = sold out
  discount_percent: number;
  offer_count: number;
  tagline?: string;
  sold?: number;
}

export interface Offer {
  id: number;
  price_cents: number;
  stock: number;
  seller_id: number;
  seller_name: string;
  seller_rating: number;
  seller_country: string;
}

export interface ProductDetails extends ProductSummary {
  description: string;
  hero_url: string | null;
  developer: string;
  release_year: number;
  offers: Offer[];
  other_editions: { slug: string; platform: string; region: string }[];
}

export interface ProductList {
  items: ProductSummary[];
  total: number;
  page: number;
  per_page: number;
  total_pages: number;
  sort: string;
}

export interface FilterOptions {
  platforms: string[];
  regions: string[];
  genres: string[];
  price_min_cents: number;
  price_max_cents: number;
}

export interface Banner {
  id: number;
  title: string;
  subtitle: string;
  cta_label: string;
  image_url: string | null;
  fallback_image_url: string | null;
  product_slug: string | null;
  product_name: string | null;
  price_cents: number | null;
  reference_price_cents: number | null;
}

export interface User {
  id: number;
  name: string;
  email: string;
}

export interface OfferLookup {
  id: number;
  price_cents: number;
  stock: number;
  seller_name: string;
  product: { slug: string; name: string; cover_url: string | null; platform: string; region: string };
}

export interface OrderItem {
  id: number;
  offer_id: number;
  product_name: string;
  product_slug: string;
  cover_url: string | null;
  platform: string;
  region: string;
  seller_name: string;
  price_cents: number;
  key_code: string;
}

export interface Order {
  id: number;
  total_cents: number;
  status: string;
  created_at: string;
  items: OrderItem[];
}
