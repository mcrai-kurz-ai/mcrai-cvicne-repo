import { Order } from './order.model';

const priceFormat = new Intl.NumberFormat('cs-CZ', {
  style: 'currency',
  currency: 'CZK',
  minimumFractionDigits: 0,
  maximumFractionDigits: 2,
});

export function formatPrice(value: number): string {
  return priceFormat.format(value);
}

/**
 * Zakázka je po termínu, pokud není uzavřená a termín je před dneškem
 * (stejně jako na backendu: due_date < CURDATE()). Den termínu ještě není po termínu.
 */
export function isOverdue(
  order: Pick<Order, 'status' | 'dueDate'>,
  now: Date = new Date(),
): boolean {
  if (!order.dueDate || order.status === 'done' || order.status === 'cancelled') {
    return false;
  }
  // porovnání řetězců RRRR-MM-DD v místním čase; new Date('RRRR-MM-DD') by byla půlnoc UTC
  return order.dueDate < todayIso(now);
}

/** RRRR-MM-DD → dnešní datum ve stejném formátu (pro input type="date"). */
export function todayIso(now: Date = new Date()): string {
  const month = String(now.getMonth() + 1).padStart(2, '0');
  const day = String(now.getDate()).padStart(2, '0');
  return `${now.getFullYear()}-${month}-${day}`;
}
