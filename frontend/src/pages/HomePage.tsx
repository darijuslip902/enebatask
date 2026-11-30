import { useEffect, useState, type ReactNode } from 'react';
import { LuArrowRight, LuChevronLeft, LuChevronRight, LuFlame, LuSparkles, LuTrophy } from 'react-icons/lu';
import { api } from '../services/api';
import { useApi, useTitle } from '../hooks';
import { Link } from '../router';
import type { Banner, ProductSummary } from '../types';
import { formatPrice } from '../utils';
import { GameImage } from '../components/GameImage';
import { ProductGrid } from '../components/ProductCard';
import { ErrorState } from '../components/StateViews';

/**
 * The homepage is assembled from independent blocks. Each block calls its own
 * API endpoint, has its own loading and error state, and renders only what
 * the server sent - no product or promo content is written in this file.
 */
export function HomePage() {
  useTitle('');
  return (
    <div className="container home">
      <BannerBlock />
      <ProductBlock title="Deals of the week" icon={<LuFlame />} link="/store?sort=price_asc" load={api.deals} blockKey="deals" />
      <ProductBlock title="Best sellers" icon={<LuTrophy />} link="/store?sort=popularity" load={api.bestsellers} blockKey="bestsellers" />
      <ProductBlock title="Featured games" icon={<LuSparkles />} link="/store" load={api.featured} blockKey="featured" />
    </div>
  );
}

function BannerBlock() {
  const { data, error, loading, reload } = useApi(api.banners, 'banners');
  const banners = data?.items ?? [];
  const [index, setIndex] = useState(0);

  // Rotate automatically every 6 seconds.
  useEffect(() => {
    if (banners.length < 2) return;
    const timer = setInterval(() => setIndex((i) => (i + 1) % banners.length), 6000);
    return () => clearInterval(timer);
  }, [banners.length, index]);

  if (loading) return <div className="hero skeleton" aria-label="Loading banners" />;
  if (error) return <ErrorState message={`Banners could not be loaded: ${error}`} onRetry={reload} />;
  if (!banners.length) return null;

  const go = (step: number) => setIndex((i) => (i + step + banners.length) % banners.length);
  return (
    <section className="hero" aria-roledescription="carousel" aria-label="Promotions">
      {banners.map((b, i) => (
        <HeroSlide key={b.id} banner={b} active={i === index} />
      ))}
      {banners.length > 1 && (
        <>
          <button className="hero__arrow hero__arrow--prev" onClick={() => go(-1)} aria-label="Previous banner"><LuChevronLeft /></button>
          <button className="hero__arrow hero__arrow--next" onClick={() => go(1)} aria-label="Next banner"><LuChevronRight /></button>
          <div className="hero__dots">
            {banners.map((b, i) => (
              <button key={b.id} className={i === index ? 'is-active' : ''} onClick={() => setIndex(i)} aria-label={`Show banner ${i + 1}`} />
            ))}
          </div>
        </>
      )}
    </section>
  );
}

function HeroSlide({ banner, active }: { banner: Banner; active: boolean }) {
  const discount = banner.price_cents && banner.reference_price_cents
    ? Math.round((1 - banner.price_cents / banner.reference_price_cents) * 100)
    : 0;
  return (
    <div className={`hero__slide ${active ? 'is-active' : ''}`} aria-hidden={!active}>
      <GameImage src={banner.image_url} fallbackSrc={banner.fallback_image_url} name={banner.product_name ?? banner.title} className="hero__image" />
      <div className="hero__shade" />
      <div className="hero__content">
        {discount > 0 && <span className="badge badge--discount badge--large">-{discount}%</span>}
        <h1 className="hero__title">{banner.title}</h1>
        <p className="hero__subtitle">{banner.subtitle}</p>
        <div className="hero__cta-row">
          {banner.product_slug && (
            <Link to={`/product/${banner.product_slug}`} className="btn btn--primary btn--large" tabIndex={active ? 0 : -1}>
              {banner.cta_label} <LuArrowRight />
            </Link>
          )}
          {banner.price_cents !== null && (
            <span className="hero__price">
              {banner.product_name} from <b>{formatPrice(banner.price_cents)}</b>
            </span>
          )}
        </div>
      </div>
    </div>
  );
}

function ProductBlock(props: { title: string; icon: ReactNode; link: string; load: () => Promise<{ items: ProductSummary[] }>; blockKey: string }) {
  const { data, error, loading, reload } = useApi(props.load, props.blockKey);
  return (
    <section className="block">
      <div className="block__header">
        <h2 className="block__title">{props.icon} {props.title}</h2>
        <Link to={props.link} className="block__more">View all <LuArrowRight /></Link>
      </div>
      {error ? (
        <ErrorState message={`${props.title} could not be loaded: ${error}`} onRetry={reload} />
      ) : (
        <ProductGrid products={(data?.items ?? []).slice(0, 10)} loading={loading} skeletons={5} />
      )}
      {!loading && !error && data?.items.length === 0 && <p className="muted">Nothing here right now.</p>}
    </section>
  );
}
