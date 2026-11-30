import { useEffect, useState } from 'react';
import { LuBuilding2, LuCalendar, LuCheck, LuGlobe, LuInfo, LuShieldCheck, LuShoppingCart, LuStar, LuTag, LuZap } from 'react-icons/lu';
import { api } from '../services/api';
import { useApi, useTitle } from '../hooks';
import { Link, navigate } from '../router';
import type { Offer, ProductDetails } from '../types';
import { formatPrice } from '../utils';
import { useCart } from '../context/CartContext';
import { useToast } from '../context/ToastContext';
import { GameImage } from '../components/GameImage';
import { PlatformIcon } from '../components/PlatformIcon';
import { ErrorState, Spinner } from '../components/StateViews';

export function ProductPage({ slug }: { slug: string }) {
  const { data: product, error, loading, reload } = useApi(() => api.product(slug), slug);
  useTitle(product ? `${product.name} ${product.platform} key ${product.region}` : 'Product');

  if (loading) return <Spinner label="Loading product..." />;
  if (error || !product) {
    return (
      <div className="container">
        <ErrorState message={error ?? 'Product not found'} onRetry={error?.includes('not found') ? undefined : reload} />
        <p className="center"><Link to="/store" className="btn btn--primary">Browse all games</Link></p>
      </div>
    );
  }
  return <ProductView product={product} />;
}

function ProductView({ product }: { product: ProductDetails }) {
  const cart = useCart();
  const toast = useToast();
  const inStock = product.offers.filter((o) => o.stock > 0);
  // The cheapest in-stock offer is selected by default; the buyer can pick another one.
  const [selectedId, setSelectedId] = useState<number | null>(inStock[0]?.id ?? null);
  useEffect(() => setSelectedId(inStock[0]?.id ?? null), [product.id]); // eslint-disable-line react-hooks/exhaustive-deps
  const selected = product.offers.find((o) => o.id === selectedId) ?? null;
  const inCart = (offerId: number) => cart.lines.find((l) => l.offerId === offerId)?.quantity ?? 0;

  const addToCart = (offer: Offer, goToCart = false) => {
    if (inCart(offer.id) >= Math.min(offer.stock, 5)) {
      toast(`No more keys available from ${offer.seller_name}`, 'error');
      return;
    }
    cart.add({
      offerId: offer.id,
      productName: product.name,
      productSlug: product.slug,
      coverUrl: product.cover_url,
      platform: product.platform,
      region: product.region,
      sellerName: offer.seller_name,
      priceCents: offer.price_cents,
      stock: offer.stock,
    });
    toast(`${product.name} from ${offer.seller_name} added to cart`);
    if (goToCart) navigate('/cart');
  };

  return (
    <div className="product-page">
      <div className="product-hero">
        <GameImage src={product.hero_url} fallbackSrc={product.cover_url} name={product.name} className="product-hero__bg" />
        <div className="product-hero__shade" />
      </div>

      <div className="container product-page__grid">
        <div className="product-main">
          <div className="product-summary">
            <GameImage src={product.cover_url} name={product.name} className="product-summary__cover" />
            <div>
              <h1 className="product-summary__title">{product.name} <span>{product.platform} Key</span> <span className="region-tag">{product.region.toUpperCase()}</span></h1>
              <div className="product-facts">
                <span className="chip chip--large"><PlatformIcon platform={product.platform} /> {product.platform}</span>
                <span className="chip chip--large"><LuGlobe /> {product.region}</span>
                <span className="chip chip--large"><LuTag /> {product.genre}</span>
                <span className="chip chip--large"><LuBuilding2 /> {product.developer}</span>
                <span className="chip chip--large"><LuCalendar /> {product.release_year}</span>
              </div>
              <p className="product-summary__note">
                <LuInfo /> {product.region === 'Global'
                  ? 'Can be activated in any country.'
                  : `Can be activated only in ${product.region}. Check your account region before buying.`}
              </p>
              {product.other_editions.length > 0 && (
                <div className="editions">
                  <span className="muted">Other editions:</span>
                  {product.other_editions.map((e) => (
                    <Link key={e.slug} to={`/product/${e.slug}`} className="tag">
                      <PlatformIcon platform={e.platform} /> {e.platform} · {e.region}
                    </Link>
                  ))}
                </div>
              )}
            </div>
          </div>

          <section className="offers" aria-labelledby="offers-title">
            <h2 id="offers-title" className="section-title">
              {inStock.length} {inStock.length === 1 ? 'offer' : 'offers'} from sellers
            </h2>
            {product.offers.length === 0 && <p className="muted">No sellers offer this product right now.</p>}
            <div role="radiogroup" aria-label="Choose a seller offer">
              {product.offers.map((offer, i) => {
                const soldOut = offer.stock === 0;
                const isSelected = offer.id === selectedId;
                return (
                  <div
                    key={offer.id}
                    className={`offer ${isSelected ? 'is-selected' : ''} ${soldOut ? 'is-soldout' : ''}`}
                    role="radio"
                    aria-checked={isSelected}
                    aria-disabled={soldOut}
                    tabIndex={soldOut ? -1 : 0}
                    onClick={() => !soldOut && setSelectedId(offer.id)}
                    onKeyDown={(e) => (e.key === 'Enter' || e.key === ' ') && !soldOut && (e.preventDefault(), setSelectedId(offer.id))}
                  >
                    <span className="offer__radio" aria-hidden="true">{isSelected && <LuCheck />}</span>
                    <div className="offer__seller">
                      <strong>{offer.seller_name}</strong>
                      <span className="offer__rating"><LuStar /> {offer.seller_rating.toFixed(1)} · {offer.seller_country}</span>
                    </div>
                    <div className="offer__stock">
                      {soldOut ? <span className="stock stock--out">Sold out</span>
                        : offer.stock <= 2 ? <span className="stock stock--low">Only {offer.stock} left</span>
                        : <span className="stock">In stock</span>}
                      {i === 0 && !soldOut && <span className="badge badge--best">Best price</span>}
                    </div>
                    <div className="offer__price">{formatPrice(offer.price_cents)}</div>
                    <button
                      className="btn btn--primary btn--small"
                      disabled={soldOut}
                      onClick={(e) => { e.stopPropagation(); setSelectedId(offer.id); addToCart(offer); }}
                      aria-label={`Add offer from ${offer.seller_name} to cart`}
                    >
                      <LuShoppingCart /> {inCart(offer.id) ? `In cart (${inCart(offer.id)})` : 'Add'}
                    </button>
                  </div>
                );
              })}
            </div>
          </section>

          <section className="description">
            <h2 className="section-title">About the game</h2>
            <p>{product.description}</p>
          </section>
        </div>

        <aside className="buy-box" aria-label="Selected offer">
          {selected ? (
            <>
              <span className="buy-box__label">Selected offer · {selected.seller_name}</span>
              <div className="buy-box__price-row">
                <strong className="buy-box__price">{formatPrice(selected.price_cents)}</strong>
                {selected.price_cents < product.reference_price_cents && (
                  <span className="badge badge--discount">-{Math.round((1 - selected.price_cents / product.reference_price_cents) * 100)}%</span>
                )}
              </div>
              <s className="muted">{formatPrice(product.reference_price_cents)}</s>
              <button className="btn btn--primary btn--large btn--block" onClick={() => addToCart(selected, true)}>
                <LuZap /> Buy now
              </button>
              <button className="btn btn--outline btn--block" onClick={() => addToCart(selected)}>
                <LuShoppingCart /> Add to cart
              </button>
              <ul className="buy-box__perks">
                <li><LuZap /> Instant digital delivery</li>
                <li><LuShieldCheck /> Price and stock re-checked at checkout</li>
              </ul>
            </>
          ) : (
            <p className="stock stock--out">Currently sold out by all sellers.</p>
          )}
        </aside>
      </div>
    </div>
  );
}
