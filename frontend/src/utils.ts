const euro = new Intl.NumberFormat('en-IE', { style: 'currency', currency: 'EUR' });

/** 2149 -> "€21.49". All prices travel as integer cents. */
export function formatPrice(cents: number): string {
  return euro.format(cents / 100);
}

export function formatDate(iso: string): string {
  return new Date(iso).toLocaleString('en-GB', { dateStyle: 'medium', timeStyle: 'short' });
}

/** Random id for one checkout attempt (lets the server ignore duplicate clicks). */
export function newIdempotencyKey(): string {
  if (typeof crypto !== 'undefined' && 'randomUUID' in crypto) return crypto.randomUUID();
  return 'ck-' + Date.now().toString(36) + '-' + Math.random().toString(36).slice(2, 12);
}
