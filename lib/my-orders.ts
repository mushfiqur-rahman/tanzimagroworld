"use client";

// Orders placed from this browser (order number + mobile), kept in localStorage
// so the tracking page can show them without typing. Never sent anywhere except
// to /api/track when the customer opens one. Personal data stays out of URLs.

const KEY = "ta-my-orders";
const MAX = 20;

export type MyOrder = { orderNo: string; phone: string; at: number };

export function myOrders(): MyOrder[] {
  try {
    const list = JSON.parse(localStorage.getItem(KEY) ?? "[]") as unknown;
    if (!Array.isArray(list)) return [];
    return list.filter((o): o is MyOrder => Boolean(o) && typeof o.orderNo === "string" && typeof o.phone === "string").slice(0, MAX);
  } catch {
    return [];
  }
}

export function rememberOrder(orderNo: string, phone: string) {
  try {
    const list = [{ orderNo, phone, at: Date.now() }, ...myOrders().filter((o) => o.orderNo !== orderNo)].slice(0, MAX);
    localStorage.setItem(KEY, JSON.stringify(list));
  } catch { /* private mode: the customer can still type the number */ }
}

export function phoneFor(orderNo: string): string | null {
  return myOrders().find((o) => o.orderNo === orderNo)?.phone ?? null;
}
