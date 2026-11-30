import { useEffect, useState } from 'react';
import { LuCircleAlert, LuCreditCard, LuLoaderCircle, LuShieldCheck } from 'react-icons/lu';
import { api, ApiError } from '../services/api';
import { useTitle } from '../hooks';
import { Link, navigate } from '../router';
import { formatPrice, newIdempotencyKey } from '../utils';
import { useCart } from '../context/CartContext';
import { useAuth } from '../context/AuthContext';
import { GameImage } from '../components/GameImage';
import { EmptyState } from '../components/StateViews';

/** Protected page (wrapped in <RequireAuth>). Simulates the payment - no card data is collected. */
export function CheckoutPage() {
  useTitle('Checkout');
  const cart = useCart();
  const { user } = useAuth();
  const [submitting, setSubmitting] = useState(false);
  const [error, setError] = useState<string | null>(null);
  // One id per checkout attempt. If the request is sent twice (double click, retry)
  // the server sees the same id and returns the order it already created.
  const [idempotencyKey, setIdempotencyKey] = useState(newIdempotencyKey);

  // Fresh prices from the server before paying.
  useEffect(() => {
    if (!cart.lines.length) return;
    api.offers(cart.lines.map((l) => l.offerId))
      .then((res) => cart.refresh(res.items.map((o) => ({ offerId: o.id, priceCents: o.price_cents, stock: o.stock }))))
      .catch(() => undefined);
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

  if (!cart.lines.length && !submitting) {
    return (
      <div className="container">
        <EmptyState icon={<LuCreditCard />} title="Nothing to pay for">
          <p className="muted">Your cart is empty.</p>
          <Link to="/store" className="btn btn--primary">Browse games</Link>
        </EmptyState>
      </div>
    );
  }

  const pay = async () => {
    setSubmitting(true);
    setError(null);
    try {
      const res = await api.checkout(
        cart.lines.map((l) => ({ offer_id: l.offerId, quantity: l.quantity })),
        idempotencyKey,
        cart.totalCents,
      );
      cart.clear();
      navigate(`/order/${res.order.id}`);
    } catch (e) {
      const err = e as ApiError;
      setError(err.message);
      setSubmitting(false);
      // Prices or stock changed: reload them and allow a new attempt.
      if (err.status === 409) {
        setIdempotencyKey(newIdempotencyKey());
        api.offers(cart.lines.map((l) => l.offerId))
          .then((res) => cart.refresh(res.items.map((o) => ({ offerId: o.id, priceCents: o.price_cents, stock: o.stock }))))
          .catch(() => undefined);
      }
      if (err.status === 401) navigate('/login?redirect=%2Fcheckout');
    }
  };

  return (
    <div className="container checkout">
      <h1 className="page-title">Checkout</h1>
      <div className="cart-page__grid">
        <div>
          <section className="panel">
            <h2 className="section-title">1. Your keys</h2>
            {cart.lines.map((l) => (
              <div key={l.offerId} className="checkout-line">
                <GameImage src={l.coverUrl} name={l.productName} className="checkout-line__image" />
                <div className="checkout-line__info">
                  <strong>{l.productName}</strong>
                  <span className="muted">{l.platform} · {l.region} · {l.sellerName}</span>
                </div>
                <span className="muted">× {l.quantity}</span>
                <strong>{formatPrice(l.priceCents * l.quantity)}</strong>
              </div>
            ))}
          </section>

          <section className="panel">
            <h2 className="section-title">2. Payment method</h2>
            <div className="demo-payment">
              <LuShieldCheck />
              <div>
                <strong>Demo payment - no real money</strong>
                <p className="muted">
                  This is a simulated payment for the internship demo. No card details are collected and nothing is charged.
                  Keys are delivered to <b>{user?.email}</b> and saved in your order history.
                </p>
              </div>
            </div>
          </section>
        </div>

        <aside className="summary">
          <h2>Order summary</h2>
          <div className="summary__row"><span>Keys</span><span>{cart.count}</span></div>
          <div className="summary__row summary__total"><span>Total</span><span>{formatPrice(cart.totalCents)}</span></div>
          {error && <p className="warning warning--error" role="alert"><LuCircleAlert /> {error}</p>}
          <button className="btn btn--primary btn--large btn--block" onClick={pay} disabled={submitting || cart.lines.some((l) => l.stock < l.quantity)}>
            {submitting ? <><LuLoaderCircle className="spin" /> Processing...</> : 'Complete Demo Purchase'}
          </button>
          <Link to="/cart" className="link-button center-block">Back to cart</Link>
        </aside>
      </div>
    </div>
  );
}
