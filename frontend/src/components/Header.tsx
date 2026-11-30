import { LuLogOut, LuReceipt, LuShoppingCart, LuUser } from 'react-icons/lu';
import { useAuth } from '../context/AuthContext';
import { useCart } from '../context/CartContext';
import { useToast } from '../context/ToastContext';
import { Link, navigate, useLocation } from '../router';
import { SearchBar } from './SearchBar';
import { Logo } from './Logo';

const NAV_LINKS = [
  { label: 'All games', to: '/store' },
  { label: 'Steam', to: '/store?platform=Steam' },
  { label: 'Xbox', to: '/store?platform=Xbox%20Live' },
  { label: 'PlayStation', to: '/store?platform=PlayStation%20Network' },
  { label: 'Nintendo', to: '/store?platform=Nintendo%20eShop' },
  { label: 'Under €15', to: '/store?max_price=15&sort=price_asc' },
  { label: 'RPG', to: '/store?genre=RPG' },
];

export function Header() {
  const { user, logout } = useAuth();
  const { count } = useCart();
  const toast = useToast();
  const { pathname, search } = useLocation();
  const current = pathname + search;

  const handleLogout = async () => {
    await logout();
    toast('You have been signed out');
    navigate('/');
  };

  return (
    <header className="header">
      <div className="demo-notice">
        Unofficial Eneba Internship 2027 demo · not affiliated with Eneba · no real payments, demo keys only
      </div>
      <div className="header__main container">
        <Link to="/" className="header__logo" aria-label="GameVault home">
          <Logo />
        </Link>
        <SearchBar />
        <nav className="header__actions" aria-label="Account">
          {user ? (
            <>
              <Link to="/orders" className="header__action" title="My orders">
                <LuReceipt /> <span>Orders</span>
              </Link>
              <span className="header__user" title={user.email}>
                <LuUser /> <span>{user.name}</span>
              </span>
              <button className="header__action" onClick={handleLogout} title="Sign out">
                <LuLogOut /> <span>Sign out</span>
              </button>
            </>
          ) : (
            <>
              <Link to={`/login?redirect=${encodeURIComponent(current)}`} className="header__action">
                <LuUser /> <span>Log in</span>
              </Link>
              <Link to="/register" className="header__action header__action--register">
                <span>Register</span>
              </Link>
            </>
          )}
          <Link to="/cart" className="header__cart" aria-label={`Cart, ${count} items`}>
            <LuShoppingCart />
            {count > 0 && <span className="header__cart-count">{count}</span>}
          </Link>
        </nav>
      </div>
      <nav className="subnav" aria-label="Categories">
        <div className="container subnav__inner">
          {NAV_LINKS.map((link) => (
            <Link key={link.to} to={link.to} className={`subnav__link ${current === link.to ? 'is-active' : ''}`}>
              {link.label}
            </Link>
          ))}
        </div>
      </nav>
    </header>
  );
}
