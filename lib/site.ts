// Business details in one place. Everything marked TODO is a placeholder
// the owner must replace before launch.
export const site = {
  name: "Tanzim Agro World",
  nameLatin: "Tanzim Agro World",
  tagline: "আস্থা আর নির্ভরতা",
  slogan: "নিরাপদ খাদ্য, সুস্থতার নিশ্চয়তা",
  url: "https://tanzimagroworld.com",
  /** Bangla brand name, used in running text. */
  nameBn: "তানজিম এগ্রো ওয়ার্ল্ড",
  /** What we sell, in one line: page title and social previews. */
  headline: "খাঁটি মধু, হিমসাগর আম, ঘানির সরিষার তেল ও চুইঝাল",
  /**
   * Meta description (about 150-160 characters), answer-first for search
   * engines and AI answers: who we are, what we sell, where it comes from,
   * and how to get it (nationwide cash on delivery).
   */
  description:
    "তানজিম এগ্রো ওয়ার্ল্ড: সুন্দরবনের খাঁটি মধু, সাতক্ষীরার কেমিক্যালমুক্ত হিমসাগর আম, ঘানি ভাঙা সরিষার তেল ও তাজা চুইঝাল। সারা দেশে ক্যাশ অন ডেলিভারি।",
  /** Official Facebook page (footer link and structured-data "sameAs"). */
  facebook: "https://www.facebook.com/profile.php?id=61579066244450",
  phone: "01757876606", // TODO: real number
  whatsapp: "8801757876606", // TODO: real WhatsApp number, country code, no +
  district: "সাতক্ষীরা", // TODO
  address: "বাউখোলা, তালা", // TODO
  hours: "সকাল ৭টা থেকে রাত ৯টা",
  founder: "তানজীমুল ইসলাম", // TODO
  delivery: {
    dhaka: { label: "ঢাকার ভেতরে", fee: 60, days: "১–২ দিন" },
    outside: { label: "ঢাকার বাইরে", fee: 120, days: "২–৩ দিন" },
  },
  payments: ["ক্যাশ অন ডেলিভারি", "বিকাশ", "নগদ"],
} as const;

export type DeliveryZone = keyof typeof site.delivery;

const BN_DIGITS = "০১২৩৪৫৬৭৮৯";

/** Convert Latin digits to Bangla digits. */
export function bn(value: number | string): string {
  return String(value).replace(/\d/g, (d) => BN_DIGITS[Number(d)]);
}

/** Format taka, e.g. 1650 -> "৳১,৬৫০". */
export function taka(amount: number): string {
  return "৳" + bn(amount.toLocaleString("en-IN"));
}

export function whatsappLink(text?: string): string {
  const base = `https://wa.me/${site.whatsapp}`;
  return text ? `${base}?text=${encodeURIComponent(text)}` : base;
}

export const phoneDisplay = bn(site.phone.replace(/^(\d{5})(\d+)$/, "$1-$2"));
