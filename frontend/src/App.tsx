import type { ReactNode } from 'react';
import { matchPath, useLocation } from './router';
import { Header } from './components/Header';
import { Footer } from './components/Footer';
import { RequireAuth } from './components/RequireAuth';
import { HomePage } from './pages/HomePage';
import { CatalogPage } from './pages/CatalogPage';
import { ProductPage } from './pages/ProductPage';
import { CartPage } from './pages/CartPage';
import { CheckoutPage } from './pages/CheckoutPage';
import { OrderConfirmationPage, OrdersPage } from './pages/OrderPages';
import { LoginPage, RegisterPage } from './pages/AuthPages';
import { NotFoundPage } from './pages/NotFoundPage';

type Params = Record<string, string>;

// Every page of the app. The first pattern that matches the URL is shown.
const routes: [string, (params: Params) => ReactNode][] = [
  ['/', () => <HomePage />],
  ['/store', () => <CatalogPage mode="store" />],
  ['/search', () => <CatalogPage mode="search" />],
  ['/product/:slug', (p) => <ProductPage key={p.slug} slug={p.slug} />],
  ['/cart', () => <CartPage />],
  ['/login', () => <LoginPage />],
  ['/register', () => <RegisterPage />],
  ['/checkout', () => <RequireAuth><CheckoutPage /></RequireAuth>],
  ['/order/:id', (p) => <RequireAuth><OrderConfirmationPage key={p.id} id={p.id} /></RequireAuth>],
  ['/orders', () => <RequireAuth><OrdersPage /></RequireAuth>],
];

export function App() {
  const { pathname } = useLocation();
  let page: ReactNode = <NotFoundPage />;
  for (const [pattern, render] of routes) {
    const params = matchPath(pattern, pathname);
    if (params) {
      page = render(params);
      break;
    }
  }

  return (
    <>
      <Header />
      <main className="main">{page}</main>
      <Footer />
    </>
  );
}
