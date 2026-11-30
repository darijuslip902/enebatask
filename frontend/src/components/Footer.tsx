import { LuShieldCheck, LuZap, LuKeyRound } from 'react-icons/lu';
import { Link } from '../router';
import { Logo } from './Logo';

export function Footer() {
  return (
    <footer className="footer">
      <div className="container footer__perks">
        <div><LuZap /> <span><b>Instant delivery</b> Keys appear right after the demo payment</span></div>
        <div><LuShieldCheck /> <span><b>Server-checked prices</b> Totals are recalculated on the backend</span></div>
        <div><LuKeyRound /> <span><b>Keys in your account</b> Find every key in order history</span></div>
      </div>
      <div className="container footer__bottom">
        <Link to="/" aria-label="GameVault home"><Logo /></Link>
        <nav className="footer__links" aria-label="Footer">
          <Link to="/store">Store</Link>
          <Link to="/cart">Cart</Link>
          <Link to="/orders">My orders</Link>
          <a href="https://github.com/darijuslip902/enebatask" target="_blank" rel="noreferrer">Source code</a>
        </nav>
        <p className="footer__legal">
          GameVault is an unofficial demo created for the Eneba Internship Assignment 2027. It is not the official Eneba website.
          Sellers, prices and activation keys are fictional. Game names and artwork belong to their respective owners.
        </p>
      </div>
    </footer>
  );
}
