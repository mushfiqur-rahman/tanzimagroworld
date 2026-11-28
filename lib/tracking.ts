// Customer-facing order tracking (no account): order number + mobile number.
// Server-only.
//
// Privacy rules:
// - An order is shown only when BOTH its number and its mobile match.
// - The customer's earlier orders with the same mobile are shown only once the
//   looked-up order has been verified by the owner's phone call (status past
//   "new" and not cancelled). Otherwise anyone could place a fake order with a
//   stranger's number and read that person's order history.
// - Only what the customer needs: items, totals, steps with times, their own
//   note. No address, no admin notes.

import { select, selectOne } from "./db";
import { customerStatusLabel, TRACK_STEPS, type OrderStatus } from "./orders";

export type TrackEvent = { status: OrderStatus; label: string; at: string };
export type TrackedOrder = {
  orderNo: string;
  status: OrderStatus;
  statusLabel: string;
  placedAt: string;
  items: { name: string; label: string; qty: number; price: number }[];
  subtotal: number;
  deliveryFee: number;
  discount: number;
  total: number;
  note: string | null;
  courier: string | null;
  trackingNo: string | null;
  /** One entry per step reached, oldest first. */
  events: TrackEvent[];
};

type OrderDb = {
  id: number; order_no: string; status: OrderStatus; created_at: Date; subtotal: number; delivery_fee: number;
  discount: number; total: number; customer_note: string | null; courier: string | null; tracking_no: string | null;
};

const iso = (d: Date | string) => new Date(d).toISOString();

async function load(o: OrderDb): Promise<TrackedOrder> {
  const [items, events] = await Promise.all([
    select<{ product_name: string; variant_label: string; qty: number; unit_price: number }>(
      "SELECT product_name, variant_label, qty, unit_price FROM order_items WHERE order_id = ? ORDER BY id",
      [o.id],
    ),
    select<{ status: string; created_at: Date }>("SELECT status, created_at FROM order_events WHERE order_id = ? ORDER BY id", [o.id]),
  ]);
  // Keep the first time each step was reached (an admin may set a step twice).
  const seen = new Set<string>();
  const timeline: TrackEvent[] = [];
  for (const e of events) {
    const s = e.status as OrderStatus;
    if (!(s in customerStatusLabel) || seen.has(s)) continue;
    seen.add(s);
    timeline.push({ status: s, label: customerStatusLabel[s], at: iso(e.created_at) });
  }
  return {
    orderNo: o.order_no,
    status: o.status,
    statusLabel: customerStatusLabel[o.status],
    placedAt: iso(o.created_at),
    items: items.map((i) => ({ name: i.product_name, label: i.variant_label, qty: i.qty, price: i.unit_price })),
    subtotal: o.subtotal,
    deliveryFee: o.delivery_fee,
    discount: o.discount,
    total: o.total,
    note: o.customer_note,
    courier: o.courier,
    trackingNo: o.tracking_no,
    events: timeline,
  };
}

const COLS = "id, order_no, status, created_at, subtotal, delivery_fee, discount, total, customer_note, courier, tracking_no";

/** True once the owner has verified the order by phone (and it wasn't cancelled). */
export function isVerified(status: OrderStatus): boolean {
  return status !== "new" && status !== "cancelled";
}

/**
 * The order (if number + mobile match) and, when verified, the customer's other
 * orders with the same mobile (newest first, up to 10). Null when nothing matches.
 */
export async function trackOrder(orderNo: string, phone: string): Promise<{ order: TrackedOrder; others: TrackedOrder[]; othersHidden: boolean } | null> {
  const o = await selectOne<OrderDb>(`SELECT ${COLS} FROM orders WHERE order_no = ? AND phone = ?`, [orderNo, phone]);
  if (!o) return null;
  const order = await load(o);
  if (!isVerified(o.status)) {
    const n = await selectOne<{ n: number }>("SELECT COUNT(*) AS n FROM orders WHERE phone = ? AND id <> ?", [phone, o.id]);
    return { order, others: [], othersHidden: Number(n?.n ?? 0) > 0 };
  }
  const rows = await select<OrderDb>(`SELECT ${COLS} FROM orders WHERE phone = ? AND id <> ? ORDER BY id DESC LIMIT 10`, [phone, o.id]);
  return { order, others: await Promise.all(rows.map(load)), othersHidden: false };
}

export { TRACK_STEPS };
