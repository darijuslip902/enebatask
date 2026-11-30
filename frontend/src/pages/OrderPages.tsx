import { LuCircleCheck, LuKeyRound, LuReceipt } from 'react-icons/lu';
import { api } from '../services/api';
import { useApi, useTitle } from '../hooks';
import { Link } from '../router';
import type { Order } from '../types';
import { formatDate, formatPrice } from '../utils';
import { CopyButton } from '../components/CopyButton';
import { GameImage } from '../components/GameImage';
import { EmptyState, ErrorState, Spinner } from '../components/StateViews';

/** /order/:id - shown right after a successful demo purchase. */
export function OrderConfirmationPage({ id }: { id: string }) {
  useTitle(`Order #${id}`);
  const { data: order, error, loading, reload } = useApi(() => api.order(id), id);

  if (loading) return <Spinner label="Loading your order..." />;
  if (error || !order) return <div className="container"><ErrorState message={error ?? 'Order not found'} onRetry={reload} /></div>;

  return (
    <div className="container narrow">
      <div className="success">
        <LuCircleCheck className="success__icon" />
        <h1 className="page-title">Thank you for your purchase!</h1>
        <p className="muted">Order #{order.id} · demo payment completed · {formatDate(order.created_at)}</p>
      </div>
      <OrderCard order={order} />
      <div className="center gap">
        <Link to="/orders" className="btn btn--outline">View all orders</Link>
        <Link to="/store" className="btn btn--primary">Continue shopping</Link>
      </div>
    </div>
  );
}

/** /orders - protected order history with all purchased keys. */
export function OrdersPage() {
  useTitle('My orders');
  const { data, error, loading, reload } = useApi(api.orders, 'orders');

  if (loading) return <Spinner label="Loading your orders..." />;
  if (error) return <div className="container"><ErrorState message={error} onRetry={reload} /></div>;
  if (!data?.items.length) {
    return (
      <div className="container">
        <EmptyState icon={<LuReceipt />} title="No orders yet">
          <p className="muted">Your purchased keys will appear here.</p>
          <Link to="/store" className="btn btn--primary">Find a game</Link>
        </EmptyState>
      </div>
    );
  }
  return (
    <div className="container narrow">
      <h1 className="page-title">My orders</h1>
      {data.items.map((order) => <OrderCard key={order.id} order={order} showHeader />)}
    </div>
  );
}

function OrderCard({ order, showHeader = false }: { order: Order; showHeader?: boolean }) {
  return (
    <article className="order-card">
      {showHeader && (
        <header className="order-card__header">
          <Link to={`/order/${order.id}`}><b>Order #{order.id}</b></Link>
          <span className="muted">{formatDate(order.created_at)}</span>
          <span className="status">{order.status === 'paid' ? 'Paid (demo)' : order.status}</span>
          <strong>{formatPrice(order.total_cents)}</strong>
        </header>
      )}
      {order.items.map((item) => (
        <div key={item.id} className="order-item">
          <GameImage src={item.cover_url} name={item.product_name} className="order-item__image" />
          <div className="order-item__info">
            <Link to={`/product/${item.product_slug}`}><strong>{item.product_name}</strong></Link>
            <span className="muted">{item.platform} · {item.region} · Seller: {item.seller_name} · {formatPrice(item.price_cents)}</span>
            <div className="key">
              <LuKeyRound /> <code>{item.key_code}</code>
              <CopyButton text={item.key_code} />
            </div>
          </div>
        </div>
      ))}
      {!showHeader && (
        <footer className="order-card__footer">
          <span>Total paid (demo)</span>
          <strong>{formatPrice(order.total_cents)}</strong>
        </footer>
      )}
    </article>
  );
}
