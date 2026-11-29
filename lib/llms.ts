// Builds /llms.txt: a plain-text guide to the shop for AI assistants and answer
// engines (format: https://llmstxt.org). Everything comes from the live
// catalogue, content pages and store settings, so it stays correct when the
// owner changes products, prices or delivery charges. Server-only.

import { getCatalog } from "./catalog";
import { publishedPages } from "./content";
import { getStoreSettings } from "./store-settings";
import { paymentNames, phoneText } from "./store-config";
import { site, taka } from "./site";

/** One line of Markdown text: no line breaks inside. */
const one = (s: string) => s.replace(/\s+/g, " ").trim();

export async function buildLlmsTxt(): Promise<string> {
  const [{ categories, products }, settings, pages] = await Promise.all([
    getCatalog(),
    getStoreSettings(),
    publishedPages().catch(() => []),
  ]);
  const c = settings.contact;
  const { dhaka, outside } = settings.delivery;
  const pay = paymentNames(settings.payments);
  const url = (path: string) => `${site.url}${path}`;
  const out: string[] = [];

  out.push(`# ${site.nameLatin} (${site.nameBn})`);
  out.push("");
  out.push(`> ${one(site.description)}`);
  out.push("");
  out.push(one(`${site.nameBn} (${site.nameLatin}) is an online shop in ${c.address}, ${c.district}, Bangladesh,
    selling food products sourced directly from producers. The website is in Bangla. Prices are in Bangladeshi taka (৳).`));
  out.push("");

  out.push("## মূল তথ্য (Key facts)");
  out.push("");
  out.push(`- ঠিকানা (Location): ${c.address}, ${c.district}, বাংলাদেশ`);
  out.push(`- অর্ডার (How to order): ওয়েবসাইটে নাম, মোবাইল নম্বর আর ঠিকানা দিলেই অর্ডার হয়, অ্যাকাউন্ট লাগে না। এরপর ফোন করে অর্ডার যাচাই করা হয়। হোয়াটসঅ্যাপ বা ফোনেও অর্ডার নেওয়া হয়।`);
  out.push(`- পেমেন্ট (Payment): ${pay.join(", ")}`);
  out.push(`- ডেলিভারি (Delivery): সারা বাংলাদেশে। ${dhaka.label} ${taka(dhaka.fee)}, ${dhaka.days}; ${outside.label} ${taka(outside.fee)}, ${outside.days}।${settings.freeDeliveryOver ? ` ${taka(settings.freeDeliveryOver)}-এর বেশি কেনাকাটায় ডেলিভারি ফ্রি।` : ""}`);
  out.push(`- অর্ডার ট্র্যাক (Order tracking): অর্ডার নম্বর আর মোবাইল নম্বর দিয়ে ${url("/track")} পেজে।`);
  out.push(`- ফেরত (Returns): ডেলিভারির ২৪ ঘণ্টার মধ্যে ছবি পাঠালে নষ্ট পণ্য বদলে দেওয়া বা টাকা ফেরত দেওয়া হয়।`);
  out.push(`- যোগাযোগ (Contact): ফোন ${phoneText(c.phone)} · হোয়াটসঅ্যাপ https://wa.me/${c.whatsapp} · ফেসবুক ${site.facebook}`);
  out.push(`- সময় (Hours): ${c.hours}`);
  out.push("");

  out.push("## পণ্য (Products)");
  out.push("");
  for (const p of products) {
    const sizes = p.variants.map((v) => `${v.label} ${taka(v.price)}`).join(", ");
    const cat = categories.find((x) => x.id === p.category)?.label ?? "";
    out.push(`- [${p.name}](${url(`/products/${p.slug}`)}): ${one(p.summary)} ক্যাটাগরি: ${cat}। উৎস: ${p.origin}। দাম: ${sizes}।`);
  }
  out.push("");

  out.push("## ক্যাটাগরি (Categories)");
  out.push("");
  for (const cat of categories) {
    out.push(`- [${cat.label}](${url(`/category/${cat.id}`)}): ${one(cat.intro)}`);
  }
  out.push("");

  // Questions customers ask, with the shop's own answers (category + product FAQs).
  // Product questions get the product name, so "দাম কত?" still makes sense here.
  const faqs = [
    ...categories.flatMap((x) => x.faq),
    ...products.flatMap((p) => p.faq.map((f) => ({ q: `${p.name}: ${f.q}`, a: f.a }))),
  ].filter((f, i, all) => all.findIndex((g) => g.q === f.q) === i);
  if (faqs.length) {
    out.push("## সাধারণ প্রশ্ন (FAQ)");
    out.push("");
    for (const f of faqs) out.push(`- ${one(f.q)} — ${one(f.a)}`);
    out.push("");
  }

  if (pages.length) {
    out.push("## তথ্য পেজ (Policies and about)");
    out.push("");
    for (const pg of pages) out.push(`- [${pg.title}](${url(`/p/${pg.slug}`)})`);
    out.push("");
  }

  out.push("## Optional");
  out.push("");
  out.push(`- [Sitemap](${url("/sitemap.xml")}): সব পণ্য ও ক্যাটাগরি পেজের তালিকা`);
  out.push(`- [Facebook](${site.facebook}): অফিসিয়াল ফেসবুক পেজ`);
  out.push("");
  return out.join("\n");
}
