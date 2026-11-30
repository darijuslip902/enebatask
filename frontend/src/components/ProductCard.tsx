import { Link } from '../router';
import type { ProductSummary } from '../types';
import { formatPrice } from '../utils';
import { GameImage } from './GameImage';
import { PlatformIcon } from './PlatformIcon';

export function ProductCard({ product }: { product: ProductSummary }) {
  const soldOut = product.price_cents === null;
  return (
    <Link to={`/product/${product.slug}`} className="product-card">
      <div className="product-card__media">
        <GameImage src={product.cover_url} name={product.name} />
        {product.discount_percent > 0 && <span className="badge badge--discount">-{product.discount_percent}%</span>}
        {product.tagline && <span className="badge badge--tagline">{product.tagline}</span>}
      </div>
      <div className="product-card__body">
        <h3 className="product-card__title">{product.name}</h3>
        <div className="product-card__meta">
          <span className="chip"><PlatformIcon platform={product.platform} /> {product.platform}</span>
          <span className="region">{product.region.toUpperCase()}</span>
        </div>
        <div className="product-card__price-row">
          {soldOut ? (
            <span className="product-card__soldout">Sold out</span>
          ) : (
            <>
              <div>
                <span className="product-card__from">From</span>
                {product.discount_percent > 0 && <s className="product-card__ref">{formatPrice(product.reference_price_cents)}</s>}
              </div>
              <strong className="product-card__price">{formatPrice(product.price_cents!)}</strong>
            </>
          )}
        </div>
        <span className="product-card__offers">{product.offer_count} {product.offer_count === 1 ? 'offer' : 'offers'}</span>
      </div>
    </Link>
  );
}

/** Grey placeholder cards shown while products are loading. */
export function ProductCardSkeleton() {
  return (
    <div className="product-card product-card--skeleton" aria-hidden="true">
      <div className="product-card__media skeleton" />
      <div className="product-card__body">
        <div className="skeleton skeleton--line" />
        <div className="skeleton skeleton--line skeleton--short" />
        <div className="skeleton skeleton--line skeleton--price" />
      </div>
    </div>
  );
}

export function ProductGrid({ products, loading, skeletons = 8 }: { products: ProductSummary[]; loading?: boolean; skeletons?: number }) {
  return (
    <div className="product-grid">
      {loading
        ? Array.from({ length: skeletons }, (_, i) => <ProductCardSkeleton key={i} />)
        : products.map((p) => <ProductCard key={p.id} product={p} />)}
    </div>
  );
}
