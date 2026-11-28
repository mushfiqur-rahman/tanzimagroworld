"use client";

// The order form, shared by the product page (one item) and the cart (many).
// No account needed: name, mobile, structured address and an optional note.
// The owner calls the customer to verify, and the customer follows the order on
// /track with the order number + mobile. Logged-in customers get their saved
// details filled in. Prices shown here are for the customer only; /api/order
// recomputes everything from the database.

import Link from "next/link";
import { useEffect, useId, useState } from "react";
import { deliveryFee, type PublicConfig } from "@/lib/store-config";
import { bn, taka, type DeliveryZone } from "@/lib/site";
import { zoneForDistrict } from "@/lib/geo";
import { rememberOrder } from "@/lib/my-orders";
import { AddressPicker, checkAddress, emptyAddress, type AddressErrors, type AddressValue } from "./address-picker";

const BN = "০১২৩৪৫৬৭৮৯";
const toLatinDigits = (s: string) => s.replace(/[০-৯]/g, (d) => String(BN.indexOf(d)));
const BD_MOBILE = /^01[3-9]\d{8}$/;
const MAX_NOTE = 500;

/** One product line to order. */
export type CheckoutItem = { slug: string; variant: number; qty: number; name: string; label: string; price: number };

type Status = { kind: "idle" } | { kind: "sending" } | { kind: "bad"; text: string };
export type Placed = { orderNo: string; phone: string; message: string };
type Saved = { name: string | null; phone: string | null; addressParts?: AddressValue | null };

async function postJson(url: string, data: unknown): Promise<{ ok: boolean; status: number; body: Record<string, unknown> }> {
  const res = await fetch(url, { method: "POST", headers: { "content-type": "application/json" }, body: JSON.stringify(data) });
  const body = (await res.json().catch(() => ({}))) as Record<string, unknown>;
  return { ok: res.ok, status: res.status, body };
}

export function CheckoutForm({ items, zones, config, disabled = false, onPlaced, formId = "order" }: {
  items: CheckoutItem[];
  /** Zones every item can be delivered to. */
  zones: DeliveryZone[];
  config: PublicConfig;
  /** E.g. the chosen size is sold out. */
  disabled?: boolean;
  /** Called after the order is saved (the cart empties itself). */
  onPlaced?: (placed: Placed) => void;
  /** DOM id, so "এখনই কিনুন" buttons can link to #order. */
  formId?: string;
}) {
  const id = useId();
  const [status, setStatus] = useState<Status>({ kind: "idle" });
  const [placed, setPlaced] = useState<Placed | null>(null);
  const [fields, setFields] = useState({ name: "", phone: "", note: "" });
  const [addr, setAddr] = useState<AddressValue>(emptyAddress);
  const [errors, setErrors] = useState<Partial<Record<"name" | "phone" | "note", string>>>({});
  const [addrErrors, setAddrErrors] = useState<AddressErrors>({});
  // Coupon: what the customer typed, and the server's preview of it.
  const [couponInput, setCouponInput] = useState("");
  const [coupon, setCoupon] = useState<{ code: string; discount: number; message: string } | null>(null);
  const [couponMsg, setCouponMsg] = useState<{ ok: boolean; text: string } | null>(null);

  // Logged-in customers: fill in their saved details (optional; guests skip this).
  useEffect(() => {
    let alive = true;
    fetch("/api/auth/me", { cache: "no-store" })
      .then((r) => r.json())
      .then((d: { customer: Saved | null }) => {
        if (!alive || !d.customer) return;
        setFields((f) => ({ ...f, name: f.name || d.customer!.name || "", phone: f.phone || d.customer!.phone || "" }));
        if (d.customer.addressParts) setAddr((a) => (a.divisionId ? a : { ...emptyAddress, ...d.customer!.addressParts }));
      })
      .catch(() => {});
    return () => { alive = false; };
  }, []);

  const lines = items.map(({ slug, variant, qty }) => ({ slug, variant, qty }));
  const phoneClean = toLatinDigits(fields.phone).replace(/\D/g, "");
  // The delivery zone follows the chosen district (Dhaka district = inside Dhaka).
  const zone: DeliveryZone | null = addr.districtId ? zoneForDistrict(addr.districtId, config.dhakaDistrictIds) : null;
  const zoneAllowed = zone === null || zones.includes(zone);
  const subtotal = items.reduce((s, it) => s + it.price * it.qty, 0);
  const fee = zone ? deliveryFee(config, zone, subtotal) : 0;
  const discount = coupon ? Math.min(coupon.discount, subtotal + fee) : 0;
  const total = subtotal + fee - discount;
  const busy = status.kind === "sending";
  const empty = items.length === 0;

  async function applyCoupon() {
    const c = couponInput.trim();
    if (!c || empty) return;
    setCouponMsg(null);
    try {
      const r = await postJson("/api/coupon", { code: c, items: lines, districtId: addr.districtId || null, phone: phoneClean || null });
      if (r.ok && r.body.ok) {
        setCoupon({ code: c.toUpperCase(), discount: Number(r.body.discount), message: String(r.body.message) });
        setCouponMsg({ ok: true, text: String(r.body.message) });
      } else {
        setCoupon(null);
        setCouponMsg({ ok: false, text: String(r.body.message ?? "কুপন কাজ করেনি।") });
      }
    } catch {
      setCouponMsg({ ok: false, text: "ইন্টারনেট সংযোগ পাওয়া যায়নি।" });
    }
  }

  const set = (k: keyof typeof fields) => (e: React.ChangeEvent<HTMLInputElement | HTMLTextAreaElement>) => setFields((f) => ({ ...f, [k]: e.target.value }));

  function check(): boolean {
    const e: typeof errors = {};
    if (fields.name.trim().length < 2) e.name = "আপনার নাম দিন।";
    if (!BD_MOBILE.test(phoneClean)) e.phone = "১১ সংখ্যার মোবাইল নম্বর দিন, যেমন ০১৭১২৩৪৫৬৭৮";
    if (fields.note.trim().length > MAX_NOTE) e.note = "নোট ৫০০ অক্ষরের মধ্যে লিখুন।";
    const ae = checkAddress(addr);
    setErrors(e);
    setAddrErrors(ae);
    const first = (["name", "phone"] as const).find((k) => e[k]) ?? (Object.keys(ae)[0] as keyof AddressValue | undefined) ?? (e.note ? "note" : undefined);
    if (first) { document.getElementById(`${id}-${first}`)?.focus(); return false; }
    if (!zoneAllowed) {
      setStatus({ kind: "bad", text: "এই ঠিকানায় সব পণ্য পাঠানো যায় না। ঢাকার ঠিকানা দিন বা সেই পণ্য সরিয়ে দিন।" });
      return false;
    }
    return true;
  }

  async function onSubmit(e: React.FormEvent<HTMLFormElement>) {
    e.preventDefault();
    if (busy || placed || empty || !check()) return;
    setStatus({ kind: "sending" });
    try {
      const r = await postJson("/api/order", {
        items: lines,
        name: fields.name.trim(),
        phone: phoneClean,
        address: {
          divisionId: addr.divisionId, districtId: addr.districtId, upazilaId: addr.upazilaId,
          localId: addr.localId === "" ? null : addr.localId, line: addr.line.trim(),
        },
        note: fields.note.trim(),
        website: (document.getElementById(`${id}-web`) as HTMLInputElement | null)?.value ?? "",
        coupon: coupon?.code ?? "",
      });
      if (r.body.field === "coupon") { setCoupon(null); setCouponMsg({ ok: false, text: String(r.body.message) }); }
      if (!r.ok || !r.body.orderNo) {
        setStatus({ kind: "bad", text: String(r.body.message ?? "অর্ডার পাঠানো যায়নি। হোয়াটসঅ্যাপে বা ফোনে অর্ডার করুন।") });
        return;
      }
      const done: Placed = { orderNo: String(r.body.orderNo), phone: phoneClean, message: String(r.body.message) };
      rememberOrder(done.orderNo, done.phone);
      setPlaced(done);
      setStatus({ kind: "idle" });
      onPlaced?.(done);
    } catch {
      setStatus({ kind: "bad", text: "ইন্টারনেট সংযোগ পাওয়া যায়নি। আবার চেষ্টা করুন বা ফোনে অর্ডার করুন।" });
    }
  }

  const err = (k: keyof typeof errors) => errors[k] ? <span className="err" id={`${id}-${k}-err`}>{errors[k]}</span> : null;
  const described = (k: keyof typeof errors, hint?: string) => [hint, errors[k] ? `${id}-${k}-err` : ""].filter(Boolean).join(" ") || undefined;

  return (
    <form className="order" id={formId} onSubmit={onSubmit} noValidate aria-labelledby={`${id}-oh`}>
      {/* Spam trap: hidden from people and screen readers; bots tend to fill it. */}
      <div className="sr-only-x" aria-hidden="true">
        <label htmlFor={`${id}-web`}>Website</label>
        <input id={`${id}-web`} name="website" tabIndex={-1} autoComplete="off" defaultValue="" />
      </div>
      <h2 id={`${id}-oh`}>অর্ডারের তথ্য দিন</h2>
      <p className="hint">অ্যাকাউন্ট লাগবে না। অর্ডারের পর আমরা ফোন করে নিশ্চিত করব।</p>

      <fieldset disabled={Boolean(placed)} className="order-fields">
        <div className="field">
          <label htmlFor={`${id}-name`}>আপনার নাম</label>
          <input id={`${id}-name`} value={fields.name} onChange={set("name")} autoComplete="name" maxLength={80} aria-invalid={!!errors.name} aria-describedby={described("name")} />
          {err("name")}
        </div>
        <div className="field">
          <label htmlFor={`${id}-phone`}>মোবাইল নম্বর</label>
          <input id={`${id}-phone`} value={fields.phone} onChange={set("phone")} type="tel" inputMode="numeric" autoComplete="tel" placeholder="০১XXXXXXXXX" aria-invalid={!!errors.phone} aria-describedby={described("phone", `${id}-ph`)} />
          <span className="hint" id={`${id}-ph`}>এই নম্বরে ফোন করে অর্ডার নিশ্চিত করব। অর্ডার ট্র্যাক করতেও এই নম্বর লাগবে।</span>
          {err("phone")}
        </div>
        <AddressPicker id={id} config={config} value={addr} onChange={(a) => { setAddr(a); setAddrErrors({}); }} errors={addrErrors} />
        {!zones.includes("outside") && <p className="zone-note">{items.length > 1 ? "কার্টের কিছু পণ্য" : "এই পণ্য"} এখন শুধু ঢাকার ভেতরে ডেলিভারি হয়।</p>}
        {!zoneAllowed && <p className="notice bad" role="alert">এই ঠিকানায় সব পণ্য পাঠানো যায় না। ঢাকা জেলার ঠিকানা দিন।</p>}
        <div className="field">
          <label htmlFor={`${id}-note`}>অর্ডার নোট (ঐচ্ছিক)</label>
          <textarea id={`${id}-note`} value={fields.note} onChange={set("note")} rows={3} maxLength={MAX_NOTE} placeholder="যেমন: বিকেলে ডেলিভারি দিন, বাসার পাশে মসজিদ" aria-invalid={!!errors.note} aria-describedby={described("note")} />
          {err("note")}
        </div>
      </fieldset>

      {!placed && (
        <details className="coupon-box" open={Boolean(coupon)}>
          <summary>কুপন কোড আছে?</summary>
          <div className="coupon-row">
            <label className="sr-only-x" htmlFor={`${id}-coupon`}>কুপন কোড</label>
            <input id={`${id}-coupon`} value={couponInput} onChange={(e) => { setCouponInput(e.target.value); if (coupon) setCoupon(null); }} placeholder="যেমন: EID10" autoCapitalize="characters" maxLength={30} />
            <button type="button" className="btn btn-ghost" onClick={applyCoupon} disabled={!couponInput.trim()}>প্রয়োগ করুন</button>
          </div>
          {couponMsg && <p className={`notice ${couponMsg.ok ? "ok" : "bad"}`} role="status">{couponMsg.text}</p>}
        </details>
      )}

      <div className="total num" aria-live="polite">
        {items.map((it) => (
          <div key={`${it.slug}-${it.variant}`}><span>{it.name} {it.label} × {bn(it.qty)}</span><span>{taka(it.price * it.qty)}</span></div>
        ))}
        <div><span>ডেলিভারি</span><span>{zone ? taka(fee) : "জেলা বেছে নিলে দেখাবে"}</span></div>
        {discount > 0 && <div className="discount"><span>কুপন {coupon?.code}</span><span>−{taka(discount)}</span></div>}
        <div className="grand"><span>মোট, হাতে পেয়ে দিবেন</span><span>{taka(total)}</span></div>
      </div>

      {placed ? (
        <div className="notice ok placed" role="status">
          <p><b>{placed.message}</b></p>
          <p>অর্ডার নম্বর: <b className="num">{placed.orderNo}</b></p>
          <Link className="btn btn-primary" href={`/track?order=${encodeURIComponent(placed.orderNo)}`}>অর্ডারের অবস্থা দেখুন</Link>
        </div>
      ) : (
        <button className="btn btn-primary btn-lg" type="submit" disabled={busy || disabled || empty}>
          {busy ? "অপেক্ষা করুন..." : "অর্ডার নিশ্চিত করুন"}
        </button>
      )}
      {status.kind === "bad" && <p className="notice bad" role="alert">{status.text}</p>}
    </form>
  );
}
