import { useEffect, useState } from 'react';
import { LuCircleAlert, LuLock, LuMinus, LuPlus, LuShoppingCart, LuTrash2 } from 'react-icons/lu';
import { api } from '../services/api';
import { useTitle } from '../hooks';
import { Link, navigate } from '../router';
import { formatPrice } from '../utils';
import { MAX_PER_OFFER, useCart } from '../context/CartContext';
import { useAuth } from '../context/AuthContext';
import { GameImage } from '../components/GameImage';
import { EmptyState } from '../components/StateViews';

export function CartPage() {
  useTitle('Cart');
  const cart = useCart();
  const { user } = useAuth();
  const [changed, setChanged] = useState<number[]>([]);

  // When the cart opens, ask the server for current prices and stock.
  const ids = cart.lines.map((l) => l.offerId).join(',');
  useEffect(() => {
    if (!ids) return;
    api.offers(ids.split(',').map(Number))
      .then((res) => {
        const priceChanged = res.items.filter((o) => cart.lines.some((l) => l.offerId === o.id && l.priceCents !== o.price_cents));
        setChanged(priceChanged.map((o) => o.id));
        cart.refresh(res.items.map((o) => ({ offerId: o.id, priceCents: o.price_cents, stock: o.stock })));
      })
      .catch(() => undefined);
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [ids]);

  if (cart.lines.length === 0) {
    return (
      <div className="container">
        <EmptyState icon={<LuShoppingCart />} title="Your cart is empty">
          <p className="muted">Find a game, pick the seller you like and add the offer here.</p>
          <Link to="/store" className="btn btn--primary">Browse games</Link>
        </EmptyState>
      </div>
    );
  }

  const unavailable = cart.lines.filter((l) => l.stock < l.quantity);
  const goToCheckout = () => navigate(user ? '/checkout' : '/login?redirect=%2Fcheckout');

  return (
    <div className="container cart-page">
      <h1 className="page-title">Your cart <span className="muted">({cart.count} {cart.count === 1 ? 'key' : 'keys'})</span></h1>
      <div className="cart-page__grid">
        <div className="cart-lines">
          {cart.lines.map((line) => (
            <article key={line.offerId} className="cart-line">
              <Link to={`/product/${line.productSlug}`} className="cart-line__image">
                <GameImage src={line.coverUrl} name={line.productName} />
              </Link>
              <div className="cart-line__info">
                <Link to={`/product/${line.productSlug}`} className="cart-line__name">{line.productName}</Link>
                <span className="muted">{line.platform} · {line.region}</span>
                <span className="cart-line__seller">Seller: <b>{line.sellerName}</b></span>
                {changed.includes(line.offerId) && <span className="warning"><LuCircleAlert /> Price updated by the seller</span>}
                {line.stock === 0 && <span className="warning warning--error"><LuCircleAlert /> Sold out - please remove</span>}
                {line.stock > 0 && line.stock < line.quantity && <span className="warning warning--error"><LuCircleAlert /> Only {line.stock} left</span>}
              </div>
              <div className="qty" aria-label="Quantity">
                <button onClick={() => cart.setQuantity(line.offerId, line.quantity - 1)} disabled={line.quantity <= 1} aria-label="Decrease quantity"><LuMinus /></button>
                <span>{line.quantity}</span>
                <button onClick={() => cart.setQuantity(line.offerId, line.quantity + 1)} disabled={line.quantity >= Math.min(line.stock, MAX_PER_OFFER)} aria-label="Increase quantity"><LuPlus /></button>
              </div>
              <div className="cart-line__price">{formatPrice(line.priceCents * line.quantity)}</div>
              <button className="icon-button" onClick={() => cart.remove(line.offerId)} aria-label={`Remove ${line.productName}`}><LuTrash2 /></button>
            </article>
          ))}
        </div>

        <aside className="summary">
          <h2>Order summary</h2>
          <div className="summary__row"><span>Items</span><span>{cart.count}</span></div>
          <div className="summary__row"><span>Service fee</span><span>{formatPrice(0)}</span></div>
          <div className="summary__row summary__total"><span>Total</span><span>{formatPrice(cart.totalCents)}</span></div>
          <button className="btn btn--primary btn--large btn--block" disabled={unavailable.length > 0} onClick={goToCheckout}>
            {user ? 'Proceed to checkout' : <><LuLock /> Log in to check out</>}
          </button>
          {unavailable.length > 0 && <p className="warning warning--error">Remove unavailable items to continue.</p>}
          <p className="muted small">The final price is confirmed by the server at checkout.</p>
        </aside>
      </div>
    </div>
  );
}
