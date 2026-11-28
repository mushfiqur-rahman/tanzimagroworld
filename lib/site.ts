// Business details in one place. Everything marked TODO is a placeholder
// the owner must replace before launch.
export const site = {
  name: "Tanzim Agro World",
  nameLatin: "Tanzim Agro World",
  tagline: "আস্থা আর নির্ভরতা",
  slogan: "নিরাপদ খাদ্য, সুস্থতার নিশ্চয়তা",
  url: "https://tanzimagroworld.com",
  description:
    "Tanzim Agro World একটি অনলাইন শপ: ভেটকি, পার্সে ও বাগদা-গলদা চিংড়িসহ লোনা পানির মাছ, খুলনার চুইঝাল, চাকের মধু, ঘানির সরিষার তেল আর ঘরে তৈরি আচার ও গুড়। প্রতিটি পণ্যের উৎস लेखা, सारा बांलादेशे क्याश अन डेलिभारी।",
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
