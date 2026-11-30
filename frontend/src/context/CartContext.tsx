// Shopping cart kept in React state and saved to localStorage so it survives a refresh.
// Each line is one seller offer. Prices here are only for display - the server
// recalculates the real total at checkout.
import { createContext, useCallback, useContext, useEffect, useMemo, useState, type ReactNode } from 'react';

export interface CartLine {
  offerId: number;
  quantity: number;
  productName: string;
  productSlug: string;
  coverUrl: string | null;
  platform: string;
  region: string;
  sellerName: string;
  priceCents: number;
  stock: number;
}

interface CartState {
  lines: CartLine[];
  count: number;
  totalCents: number;
  add: (line: Omit<CartLine, 'quantity'>, quantity?: number) => void;
  setQuantity: (offerId: number, quantity: number) => void;
  remove: (offerId: number) => void;
  clear: () => void;
  /** Replace price/stock with fresh values from the server. */
  refresh: (updates: { offerId: number; priceCents: number; stock: number }[]) => void;
}

const STORAGE_KEY = 'gamevault_cart_v1';
export const MAX_PER_OFFER = 5;
const CartContext = createContext<CartState | null>(null);

function loadCart(): CartLine[] {
  try {
    const saved = JSON.parse(localStorage.getItem(STORAGE_KEY) ?? '[]');
    return Array.isArray(saved) ? saved.filter((l) => typeof l?.offerId === 'number' && l.quantity > 0) : [];
  } catch {
    return [];
  }
}

export function CartProvider({ children }: { children: ReactNode }) {
  const [lines, setLines] = useState<CartLine[]>(loadCart);

  useEffect(() => {
    localStorage.setItem(STORAGE_KEY, JSON.stringify(lines));
  }, [lines]);

  // Keep several open tabs in sync.
  useEffect(() => {
    const onStorage = (e: StorageEvent) => e.key === STORAGE_KEY && setLines(loadCart());
    window.addEventListener('storage', onStorage);
    return () => window.removeEventListener('storage', onStorage);
  }, []);

  const limit = (quantity: number, stock: number) => Math.max(1, Math.min(quantity, stock, MAX_PER_OFFER));

  const add = useCallback((line: Omit<CartLine, 'quantity'>, quantity = 1) => {
    setLines((current) => {
      const existing = current.find((l) => l.offerId === line.offerId);
      if (existing) {
        return current.map((l) => (l.offerId === line.offerId ? { ...l, ...line, quantity: limit(l.quantity + quantity, line.stock) } : l));
      }
      return [...current, { ...line, quantity: limit(quantity, line.stock) }];
    });
  }, []);

  const setQuantity = useCallback((offerId: number, quantity: number) => {
    setLines((current) => current.map((l) => (l.offerId === offerId ? { ...l, quantity: limit(quantity, l.stock) } : l)));
  }, []);

  const remove = useCallback((offerId: number) => setLines((current) => current.filter((l) => l.offerId !== offerId)), []);
  const clear = useCallback(() => setLines([]), []);

  const refresh = useCallback((updates: { offerId: number; priceCents: number; stock: number }[]) => {
    setLines((current) =>
      current.map((l) => {
        const u = updates.find((x) => x.offerId === l.offerId);
        return u ? { ...l, priceCents: u.priceCents, stock: u.stock } : { ...l, stock: 0 };
      }),
    );
  }, []);

  const value = useMemo<CartState>(() => ({
    lines,
    count: lines.reduce((sum, l) => sum + l.quantity, 0),
    totalCents: lines.reduce((sum, l) => sum + l.priceCents * l.quantity, 0),
    add, setQuantity, remove, clear, refresh,
  }), [lines, add, setQuantity, remove, clear, refresh]);

  return <CartContext.Provider value={value}>{children}</CartContext.Provider>;
}

export function useCart(): CartState {
  const context = useContext(CartContext);
  if (!context) throw new Error('useCart must be used inside <CartProvider>');
  return context;
}
