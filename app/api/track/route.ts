// Order tracking for customers without an account: order number + mobile.
// Both must match; rate-limited per IP so order numbers can't be guessed.
import { serverTrouble } from "@/lib/api";
import { clientIp } from "@/lib/auth";
import { dbConfigured } from "@/lib/db";
import { trackOrder } from "@/lib/tracking";

// 20 lookups per IP per 10 minutes (in memory).
const hits = new Map<string, number[]>();
function limited(ip: string): boolean {
  const now = Date.now();
  const list = (hits.get(ip) ?? []).filter((t) => now - t < 600_000);
  list.push(now);
  hits.set(ip, list);
  if (hits.size > 5000) hits.clear();
  return list.length > 20;
}

const toLatin = (s: string) => s.replace(/[০-৯]/g, (d) => String("০১২৩৪৫৬৭৮৯".indexOf(d)));

export async function POST(request: Request) {
  if (limited(clientIp(request))) return Response.json({ message: "অনেকবার চেষ্টা হয়েছে। ১০ মিনিট পরে আবার চেষ্টা করুন।" }, { status: 429 });
  const b = (await request.json().catch(() => null)) as { orderNo?: unknown; phone?: unknown } | null;
  const orderNo = typeof b?.orderNo === "string" ? toLatin(b.orderNo).trim().toUpperCase() : "";
  const phone = typeof b?.phone === "string" ? toLatin(b.phone).replace(/\D/g, "") : "";
  if (!/^[A-Z]{2}-\d{6}-[A-Z0-9]{4}$/.test(orderNo)) return Response.json({ message: "অর্ডার নম্বর ঠিক নয়, যেমন TA-261128-AB3K।" }, { status: 400 });
  if (!/^01[3-9]\d{8}$/.test(phone)) return Response.json({ message: "অর্ডারের সময় দেওয়া ১১ সংখ্যার মোবাইল নম্বর দিন।" }, { status: 400 });
  if (!dbConfigured()) return Response.json({ message: "এখন অর্ডার দেখা যাচ্ছে না। ফোনে যোগাযোগ করুন।" }, { status: 503 });
  try {
    const r = await trackOrder(orderNo, phone);
    if (!r) return Response.json({ message: "এই অর্ডার নম্বর আর মোবাইল নম্বর মেলেনি। দুটোই আবার দেখে নিন।" }, { status: 404 });
    return Response.json(r, { headers: { "cache-control": "private, no-store" } });
  } catch (e) {
    return serverTrouble("track", e);
  }
}
