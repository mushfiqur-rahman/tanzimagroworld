"use client";

// /track: look up an order by order number + mobile and see its progress:
// অর্ডার পাওয়া গেছে → ফোনে যাচাই → প্যাক → কুরিয়ারে → পথে → ডেলিভারি.
// Orders placed from this browser are listed for one-tap lookup.

import { useEffect, useId, useState } from "react";
import { myOrders, phoneFor, type MyOrder } from "@/lib/my-orders";
import { bn, taka } from "@/lib/site";

type Status = "new" | "confirmed" | "packed" | "shipped" | "on_the_way" | "delivered" | "returned" | "cancelled";
type TrackEvent = { status: Status; label: string; at: string };
type Order = {
  orderNo: string; status: Status; statusLabel: string; placedAt: string;
  items: { name: string; label: string; qty: number; price: number }[];
  subtotal: number; deliveryFee: number; discount: number; total: number;
  note: string | null; courier: string | null; trackingNo: string | null; events: TrackEvent[];
};
type Result = { order: Order; others: Order[]; othersHidden: boolean };

const STEPS: { status: Status; label: string }[] = [
  { status: "new", label: "অর্ডার পাওয়া গেছে" },
  { status: "confirmed", label: "ফোনে যাচাই হয়েছে" },
  { status: "packed", label: "প্যাক করা হয়েছে" },
  { status: "shipped", label: "কুরিয়ারে দেওয়া হয়েছে" },
  { status: "on_the_way", label: "পথে আছে" },
  { status: "delivered", label: "ডেলিভারি হয়েছে" },
];

const when = (iso: string) =>
  new Intl.DateTimeFormat("bn-BD", { timeZone: "Asia/Dhaka", day: "numeric", month: "short", hour: "numeric", minute: "2-digit" }).format(new Date(iso));

/** Step-by-step progress for one order. */
function Timeline({ o }: { o: Order }) {
  const ended = o.status === "cancelled" || o.status === "returned";
  const at = new Map(o.events.map((e) => [e.status, e.at]));
  const reached = STEPS.findIndex((s) => s.status === o.status);
  // For cancelled/returned, show the steps that actually happened, then the end.
  const lastDone = ended ? Math.max(...STEPS.map((s, i) => (at.has(s.status) ? i : -1))) : reached;
  return (
    <ol className="track-steps" aria-label="অর্ডারের ধাপ">
      {STEPS.map((s, i) => {
        if (ended && i > lastDone) return null;
        const state = i < lastDone || (i === lastDone && (o.status === "delivered" || ended)) ? "done" : i === lastDone ? "current" : "todo";
        const time = at.get(s.status);
        return (
          <li key={s.status} className={`track-step is-${state}`} aria-current={state === "current" ? "step" : undefined}>
            <span className="dot" aria-hidden="true">{state === "done" ? "✓" : bn(i + 1)}</span>
            <span className="txt"><b>{s.label}</b>{time && <small>{when(time)}</small>}</span>
          </li>
        );
      })}
      {ended && (
        <li className="track-step is-ended">
          <span className="dot" aria-hidden="true">✕</span>
          <span className="txt"><b>{o.statusLabel}</b>{at.get(o.status) && <small>{when(at.get(o.status)!)}</small>}</span>
        </li>
      )}
    </ol>
  );
}

function OrderCard({ o, open = false }: { o: Order; open?: boolean }) {
  return (
    <details className="panel track-order" open={open}>
      <summary>
        <span><b className="num">{o.orderNo}</b> · <small>{when(o.placedAt)}</small></span>
        <span className={`pill st-${o.status}`}>{o.statusLabel}</span>
      </summary>
      <Timeline o={o} />
      {o.status === "shipped" || o.status === "on_the_way" ? (
        o.courier || o.trackingNo ? <p className="hint">কুরিয়ার: {o.courier ?? "—"}{o.trackingNo ? ` · ট্র্যাকিং নম্বর: ${o.trackingNo}` : ""}</p> : null
      ) : null}
      <ul className="track-items">
        {o.items.map((it, i) => (
          <li key={i}><span>{it.name} · {it.label} × {bn(it.qty)}</span><span className="num">{taka(it.price * it.qty)}</span></li>
        ))}
        <li><span>ডেলিভারি</span><span className="num">{taka(o.deliveryFee)}</span></li>
        {o.discount > 0 && <li><span>ছাড়</span><span className="num">−{taka(o.discount)}</span></li>}
        <li className="grand"><span>মোট</span><span className="num">{taka(o.total)}</span></li>
      </ul>
      {o.note && <p className="hint">আপনার নোট: {o.note}</p>}
    </details>
  );
}

export function TrackView({ initialOrder }: { initialOrder: string }) {
  const id = useId();
  const [orderNo, setOrderNo] = useState(initialOrder);
  const [phone, setPhone] = useState("");
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [result, setResult] = useState<Result | null>(null);
  const [mine, setMine] = useState<MyOrder[]>([]);

  async function lookup(no: string, ph: string) {
    setBusy(true);
    setError(null);
    try {
      const res = await fetch("/api/track", { method: "POST", headers: { "content-type": "application/json" }, body: JSON.stringify({ orderNo: no, phone: ph }) });
      const body = await res.json().catch(() => ({}));
      if (!res.ok) { setResult(null); setError(String(body.message ?? "অর্ডার পাওয়া যায়নি।")); return; }
      setResult(body as Result);
    } catch {
      setError("ইন্টারনেট সংযোগ পাওয়া যায়নি। আবার চেষ্টা করুন।");
    } finally {
      setBusy(false);
    }
  }

  // Orders placed from this browser; if the link named one of them, open it right away.
  useEffect(() => {
    const list = myOrders();
    setMine(list); // eslint-disable-line react-hooks/set-state-in-effect -- read once from localStorage after hydration
    const ph = initialOrder ? phoneFor(initialOrder) : null;
    if (initialOrder && ph) { setPhone(ph); void lookup(initialOrder, ph); }
  }, [initialOrder]);

  return (
    <div className="track-layout">
      <form className="panel track-form" onSubmit={(e) => { e.preventDefault(); void lookup(orderNo, phone); }} noValidate>
        <h2>অর্ডারের অবস্থা দেখুন</h2>
        <div className="field">
          <label htmlFor={`${id}-no`}>অর্ডার নম্বর</label>
          <input id={`${id}-no`} value={orderNo} onChange={(e) => setOrderNo(e.target.value)} placeholder="যেমন TA-261128-AB3K" autoCapitalize="characters" required />
        </div>
        <div className="field">
          <label htmlFor={`${id}-ph`}>অর্ডারের সময় দেওয়া মোবাইল নম্বর</label>
          <input id={`${id}-ph`} value={phone} onChange={(e) => setPhone(e.target.value)} type="tel" inputMode="numeric" autoComplete="tel" placeholder="০১XXXXXXXXX" required />
        </div>
        <button className="btn btn-primary" type="submit" disabled={busy || !orderNo.trim() || !phone.trim()}>{busy ? "খোঁজা হচ্ছে..." : "অবস্থা দেখুন"}</button>
        {error && <p className="notice bad" role="alert">{error}</p>}

        {mine.length > 0 && (
          <div className="track-mine">
            <p className="hint">এই ডিভাইস থেকে করা অর্ডার:</p>
            <ul>
              {mine.map((m) => (
                <li key={m.orderNo}>
                  <button type="button" className="linkish" onClick={() => { setOrderNo(m.orderNo); setPhone(m.phone); void lookup(m.orderNo, m.phone); }}>
                    {m.orderNo}
                  </button>
                </li>
              ))}
            </ul>
          </div>
        )}
      </form>

      <div className="track-result" aria-live="polite">
        {result && (
          <>
            <OrderCard o={result.order} open />
            {result.others.length > 0 && (
              <section aria-labelledby={`${id}-prev`}>
                <h2 id={`${id}-prev`} className="track-prev-h">এই নম্বরে আগের অর্ডার</h2>
                {result.others.map((o) => <OrderCard key={o.orderNo} o={o} />)}
              </section>
            )}
            {result.othersHidden && (
              <p className="hint">এই নম্বরে আগের অর্ডারও আছে। আমরা ফোনে এই অর্ডার যাচাই করার পর সেগুলোর অবস্থাও এখানে দেখাবে।</p>
            )}
          </>
        )}
      </div>
    </div>
  );
}
