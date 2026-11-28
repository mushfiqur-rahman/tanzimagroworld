// Catalogue TYPES, plus the STARTER catalogue used to seed the database
// (npm run db:seed) and as a fallback if the database is unreachable.
// The live shop reads products from the database via lib/catalog.ts.
import type { DeliveryZone } from "./site";

/** Category slug, e.g. "honey". Free text since categories are managed in the admin. */
export type CategoryId = string;

export type CategoryInfo = {
  id: CategoryId;
  label: string;
  /** One-line description for tiles and cards. */
  blurb: string;
  /** Answer-first paragraph at the top of the category page (GEO). */
  intro: string;
  /** Heading for the facts table on product pages. */
  factsTitle: string;
  /** Where this category can be delivered (e.g. fresh fish could be Dhaka only). */
  zones: DeliveryZone[];
  /** Short policy line shown on product pages in this category. */
  policy: string;
  faq: { q: string; a: string }[];
  /** Illustration for the category tile until a photo exists. */
  art?: Art;
};

export const categories: CategoryInfo[] = [
  {
    id: "honey",
    art: "jar",
    label: "খাঁটি মধু",
    blurb: "সুন্দরবনের চাকের কাঁচা মধু",
    intro:
      "তানজিম এগ্রো ওয়ার্ল্ডের মধু আসে সুন্দরবনের মৌয়ালদের কাছ থেকে সরাসরি। চাক থেকে কাটা কাঁচা মধু শুধু ছেঁকে বয়ামে ভরা হয়, জ্বাল দেওয়া বা চিনি-সিরাপ মেশানো হয় না। সারা বাংলাদেশে ক্যাশ অন ডেলিভারিতে পাঠানো হয়।",
    factsTitle: "মধুর তথ্য",
    zones: ["dhaka", "outside"],
    policy: "সারা দেশে ডেলিভারি · লিক বা নষ্ট হলে বদলে দিই",
    faq: [
      {
        q: "খাঁটি মধু চিনব কীভাবে?",
        a: "খাঁটি কাঁচা মধুতে ফুলের ঘ্রাণ থাকে, শীতে জমে যেতে পারে আর পানিতে ফেললে সহজে গলে না, নিচে জমে থাকে। চিনি বা সিরাপ মেশানো মধু সাধারণত কখনো জমে না।",
      },
      {
        q: "মধু কি সারা দেশে পাঠানো হয়?",
        a: "হ্যাঁ। বয়াম সিল করে আলাদা প্যাকে সারা বাংলাদেশে পাঠানো হয়, পণ্য হাতে পেয়ে টাকা দেবেন।",
      },
    ],
  },
  {
    id: "mango",
    art: "mango",
    label: "আম",
    blurb: "সাতক্ষীরার হিমসাগর আম, মৌসুমে",
    intro:
      "তানজিম এগ্রো ওয়ার্ল্ড সাতক্ষীরার নিজস্ব ও চেনা বাগান থেকে গাছপাকা হিমসাগর আম পাঠায়। কার্বাইড বা কোনো রাসায়নিক দিয়ে পাকানো হয় না। আমের মৌসুমে (সাধারণত মে থেকে জুলাই) অর্ডার নেওয়া হয় এবং ঝুড়ি বা কার্টনে সারা দেশে পাঠানো হয়।",
    factsTitle: "আমের তথ্য",
    zones: ["dhaka", "outside"],
    policy: "সারা দেশে ডেলিভারি · নষ্ট আম পেলে ছবি দিন, সমপরিমাণ টাকা ফেরত",
    faq: [
      {
        q: "সাতক্ষীরার আম কখন পাওয়া যায়?",
        a: "সাতক্ষীরার হিমসাগর আম সাধারণত মে মাসের শেষ থেকে জুন-জুলাই পর্যন্ত পাওয়া যায়। মৌসুমের বাইরে অর্ডার নেওয়া হয় না।",
      },
      {
        q: "আম কি কেমিক্যাল দিয়ে পাকানো?",
        a: "না। গাছে পাকা বা প্রায় পাকা আম পেড়ে পাঠানো হয়, কার্বাইড, ইথোফন বা ফরমালিন দেওয়া হয় না।",
      },
    ],
  },
  {
    id: "mustard-oil",
    art: "bottle",
    label: "সরিষার তেল",
    blurb: "কাঠের ঘানিতে ভাঙা খাঁটি তেল",
    intro:
      "তানজিম এগ্রো ওয়ার্ল্ডের সরিষার তেল দেশি সরিষা থেকে কাঠের ঘানিতে ধীরে চাপ দিয়ে ভাঙা। কোনো পাম বা সয়াবিন তেল, রং বা সুগন্ধি মেশানো হয় না, তাই ঝাঁঝ আর ঘ্রাণ আসল থাকে।",
    factsTitle: "তেলের তথ্য",
    zones: ["dhaka", "outside"],
    policy: "সারা দেশে ডেলিভারি · লিক হলে বদলে দিই",
    faq: [
      {
        q: "ঘানি ভাঙা সরিষার তেল কী?",
        a: "কাঠের ঘানিতে কম তাপে ধীরে চাপ দিয়ে বের করা সরিষার তেল। মেশিনের তেলের চেয়ে ঝাঁঝ ও ঘ্রাণ বেশি থাকে, আর কোনো রাসায়নিকে পরিশোধন করা হয় না।",
      },
    ],
  },
  {
    id: "chui-jhal",
    art: "stem",
    label: "চুইঝাল",
    blurb: "খুলনা-সাতক্ষীরার তাজা চুইঝাল",
    intro:
      "চুইঝাল খুলনা, সাতক্ষীরা ও যশোর অঞ্চলের একটি লতানো গাছের কাণ্ড, যা মাংস ও মাছে ঝাল আর ঝাঁঝালো ঘ্রাণ দেয়। তানজিম এগ্রো ওয়ার্ল্ড চাষির কাছ থেকে সরাসরি তাজা চুইঝাল এনে সারা দেশে পাঠায়।",
    factsTitle: "চুইঝালের তথ্য",
    zones: ["dhaka", "outside"],
    policy: "সারা দেশে ডেলিভারি · নষ্ট পেলে বদলে দিই",
    faq: [
      {
        q: "চুইঝাল কীভাবে রান্না করব?",
        a: "কাণ্ড ছোট টুকরো করে খোসাসহ মাংস বা মাছের সাথে রান্না করুন। রান্নার পর টুকরোগুলো চিবিয়ে খাওয়া যায়।",
      },
    ],
  },
];

/** Illustration used until real photos exist. */
export type Art =
  | "mango"
  | "bottle"
  | "jar"
  | "ghee"
  | "pickle"
  | "gur"
  | "muri"
  | "fish"
  | "prawn"
  | "stem";

/**
 * One product picture. `src` is a real photo in /public (e.g. "/products/bhetki-1.jpg").
 * Without `src`, the slot shows the illustration (`art`) or a "photo coming" box.
 */
export type ProductImage = {
  src?: string;
  alt: string;
  caption: string;
  art?: Art;
  /** Close-up framing for the illustration fallback. */
  closeUp?: boolean;
};

export type Variant = {
  /** Database id (absent in the starter catalogue). */
  id?: number;
  label: string; // "১ লিটার", "কাটা ও ধোয়া, ১ কেজি"
  price: number; // taka
  compareAt?: number; // old price, only when there is a real discount
  /** Units in stock; undefined = not tracked (always orderable). */
  stock?: number;
};

export type Product = {
  /** Database id (absent in the starter catalogue). */
  id?: number;
  slug: string;
  name: string;
  short: string; // shown on cards
  category: CategoryId;
  art?: Art;
  badge?: string;
  variants: Variant[];
  defaultVariant: number;
  /** One- or two-sentence direct answer: what it is, where from, what for. */
  summary: string;
  origin: string;
  facts: { label: string; value: string }[];
  /** Question-led sections for the product page (GEO). */
  sections: { q: string; a: string }[];
  faq: { q: string; a: string }[];
  related: string[];
  /** Food only: how it tastes and feels to eat. Leave out for non-food items. */
  taste?: Taste;
  /** Product photos in display order. When empty, a default photo checklist is shown. */
  images?: ProductImage[];
  metaTitle?: string;
  metaDescription?: string;
};

export type TasteKey =
  | "sweet"
  | "sour"
  | "spicy"
  | "pungent"
  | "bitter"
  | "salty";
export const tasteLabels: Record<TasteKey, string> = {
  sweet: "মিষ্টি",
  sour: "টক",
  spicy: "ঝাল",
  pungent: "ঝাঁঝ",
  bitter: "তিতকুটে",
  salty: "নোনতা",
};
export type Taste = {
  /** One line shown on cards. */
  oneLine: string;
  /** 1 (barely) to 5 (very strong). List only what matters for this product. */
  levels: Partial<Record<TasteKey, 1 | 2 | 3 | 4 | 5>>;
  texture: string;
  aroma: string;
  bestWith: string[];
};

export const products: Product[] = [
  {
    slug: "sundarban-honey",
    name: "সুন্দরবনের চাকের মধু",
    short: "কাঁচা মধু · জ্বাল দেওয়া নয়",
    category: "honey",
    art: "jar",
    badge: "সবচেয়ে প্রিয়",
    variants: [
      { label: "২৫০ গ্রাম", price: 450 },
      { label: "৫০০ গ্রাম", price: 850 },
      { label: "১ কেজি", price: 1650, compareAt: 1750 },
    ],
    defaultVariant: 1,
    summary:
      "সুন্দরবনের মৌয়ালদের কাছ থেকে সরাসরি আনা চাকের কাঁচা মধু। জ্বাল দেওয়া বা চিনি মেশানো নয়, শুধু ছেঁকে বয়ামে ভরা। সারা বাংলাদেশে ক্যাশ অন ডেলিভারি।",
    origin: "সুন্দরবন, সাতক্ষীরা-খুলনা",
    facts: [
      { label: "উপাদান", value: "১০০% কাঁচা মধু" },
      { label: "উৎস", value: "সুন্দরবন, সাতক্ষীরা-খুলনা" },
      { label: "প্রক্রিয়া", value: "শুধু ছাঁকা, জ্বাল দেওয়া নয়" },
      { label: "মেয়াদ", value: "সঠিকভাবে রাখলে ২ বছর" },
      { label: "সংরক্ষণ", value: "স্বাভাবিক তাপমাত্রায়, ফ্রিজে নয়" },
    ],
    sections: [
      {
        q: "এই মধু কোথা থেকে আসে?",
        a: "সুন্দরবনের মৌসুমে মৌয়ালরা বনের ভেতরের চাক থেকে মধু কাটেন। আমরা তাঁদের কাছ থেকে সরাসরি কিনে ছেঁকে বয়ামে ভরি, মাঝে কোনো আড়তদার নেই।",
      },
      {
        q: "মধু জমে গেলে কি নষ্ট হয়ে গেছে?",
        a: "না। কাঁচা মধু ঠান্ডায় জমে যেতে পারে, এটা খাঁটি মধুর স্বাভাবিক বৈশিষ্ট্য। বয়াম গরম পানিতে কিছুক্ষণ রাখলে আবার তরল হয়।",
      },
    ],
    faq: [
      { q: "মধুতে কি চিনি মেশানো?", a: "না। আমরা কোনো চিনি, সিরাপ বা পানি মেশাই না।" },
      { q: "দাম কত?", a: "২৫০ গ্রাম ৳৪৫০, ৫০০ গ্রাম ৳৮৫০ আর ১ কেজি ৳১,৬৫০। ডেলিভারি চার্জ আলাদা।" },
    ],
    related: ["himsagar-mango", "mustard-oil", "chui-jhal"],
    taste: {
      oneLine: "হালকা টক-মিষ্টি, পাতলা",
      levels: { sweet: 4, sour: 2 },
      texture: "তুলনামূলক পাতলা, সহজে গড়িয়ে পড়ে",
      aroma: "বনের ফুলের হালকা ঘ্রাণ",
      bestWith: ["গরম পানি ও লেবু", "রুটি", "চা"],
    },
  },
  {
    slug: "himsagar-mango",
    name: "সাতক্ষীরার হিমসাগর আম",
    short: "গাছপাকা · কেমিক্যাল ছাড়া",
    category: "mango",
    art: "mango",
    badge: "মৌসুমি",
    variants: [
      { label: "৫ কেজি", price: 850 },
      { label: "১০ কেজি", price: 1600, compareAt: 1700 },
      { label: "২০ কেজি", price: 3100, compareAt: 3400 },
    ],
    defaultVariant: 1,
    summary:
      "সাতক্ষীরার বাগান থেকে পাড়া গাছপাকা হিমসাগর আম। কার্বাইড বা কোনো রাসায়নিক ছাড়া, মৌসুমে (মে থেকে জুলাই) ঝুড়ি বা কার্টনে সারা দেশে ক্যাশ অন ডেলিভারি।",
    origin: "সাতক্ষীরা",
    facts: [
      { label: "জাত", value: "হিমসাগর (খিরসাপাত)" },
      { label: "উৎস", value: "সাতক্ষীরা" },
      { label: "পাকানো", value: "গাছে পাকা, কোনো রাসায়নিক নয়" },
      { label: "মৌসুম", value: "সাধারণত মে মাসের শেষ থেকে জুলাই" },
      { label: "সংরক্ষণ", value: "খোলা বাতাসে রাখুন, পাকলে ফ্রিজে ৩–৪ দিন" },
      { label: "প্যাকেট", value: "বাতাস চলাচলের ঝুড়ি বা কার্টন" },
    ],
    sections: [
      {
        q: "হিমসাগর আম কেমন?",
        a: "হিমসাগর বাংলাদেশের সবচেয়ে পছন্দের আমগুলোর একটি: আঁশ নেই বললেই চলে, আঁটি পাতলা, শাঁস হলুদ আর খুব মিষ্টি ও রসালো। পাকলেও খোসা সবুজ থাকতে পারে।",
      },
      {
        q: "সাতক্ষীরার আম আলাদা কেন?",
        a: "সাতক্ষীরার মাটি আর আবহাওয়ায় হিমসাগর অন্য অঞ্চলের আগে পাকে, তাই মৌসুমের শুরুতেই পাওয়া যায়। আমরা চেনা বাগান থেকে নিজেরা দেখে আম পাড়াই।",
      },
      {
        q: "আম কীভাবে পাঠানো হয়?",
        a: "আম পেড়ে বাছাই করে খড় বা কাগজ দিয়ে ঝুড়ি বা কার্টনে প্যাক করা হয়, যাতে পথে চাপ না লাগে। ঢাকায় সাধারণত ১–২ দিন, বাইরে ২–৩ দিনে পৌঁছায়।",
      },
    ],
    faq: [
      { q: "আম কি কেমিক্যাল দিয়ে পাকানো?", a: "না। কার্বাইড, ইথোফন বা ফরমালিন দেওয়া হয় না। পথে আম নিজে থেকেই পাকে।" },
      { q: "নষ্ট আম পেলে কী হবে?", a: "ডেলিভারির ২৪ ঘণ্টার মধ্যে নষ্ট আমের ছবি পাঠালে সমপরিমাণ টাকা ফেরত দেওয়া হয়।" },
      { q: "মৌসুমের বাইরে অর্ডার করা যায়?", a: "না। আম শুধু মৌসুমে পাঠানো হয়। আগে থেকে জানতে ফেসবুক পেজে বা হোয়াটসঅ্যাপে যোগাযোগ করুন।" },
    ],
    related: ["sundarban-honey", "mustard-oil", "chui-jhal"],
    taste: {
      oneLine: "খুব মিষ্টি, আঁশ ছাড়া, রসালো",
      levels: { sweet: 5, sour: 1 },
      texture: "নরম, আঁশহীন, রসে ভরা শাঁস",
      aroma: "পাকা আমের মিষ্টি ঘ্রাণ",
      bestWith: ["এমনি খাওয়া", "দুধ-ভাত", "আমের জুস", "লাচ্ছি"],
    },
  },
  {
    slug: "mustard-oil",
    name: "ঘানি ভাঙা খাঁটি সরিষার তেল",
    short: "কাঠের ঘানি · ঠান্ডা চাপ",
    category: "mustard-oil",
    art: "bottle",
    variants: [
      { label: "৫০০ মিলি", price: 180 },
      { label: "১ লিটার", price: 340, compareAt: 360 },
      { label: "২ লিটার", price: 660, compareAt: 720 },
    ],
    defaultVariant: 1,
    summary:
      "দেশি সরিষা কাঠের ঘানিতে ঠান্ডা চাপে ভাঙা খাঁটি তেল। ঝাঁঝালো গন্ধ, কোনো পাম-সয়াবিন তেল বা রং মেশানো নয়। রান্না, ভর্তা আর আচারের জন্য, সারা দেশে ক্যাশ অন ডেলিভারি।",
    origin: "সাতক্ষীরা",
    facts: [
      { label: "উপাদান", value: "১০০% সরিষা, আর কিছু নয়" },
      { label: "উৎস", value: "সাতক্ষীরা" },
      { label: "তৈরির পদ্ধতি", value: "কাঠের ঘানি, ঠান্ডা চাপ" },
      { label: "মেয়াদ", value: "তৈরির তারিখ থেকে ৬ মাস" },
      { label: "সংরক্ষণ", value: "রোদ থেকে দূরে, মুখ বন্ধ করে রাখুন" },
      { label: "প্যাকেট", value: "ফুড গ্রেড বোতল, লিক-প্রুফ সিল" },
    ],
    sections: [
      {
        q: "এই তেল কীভাবে তৈরি?",
        a: "দেশি সরিষা রোদে শুকিয়ে কাঠের ঘানিতে ধীরে চাপ দেওয়া হয়, তাই তাপে তেলের ঝাঁঝ আর গন্ধ নষ্ট হয় না। কোনো পাম বা সয়াবিন তেল মেশানো হয় না।",
      },
      {
        q: "খাঁটি সরিষার তেল চিনবেন কীভাবে?",
        a: "খাঁটি ঘানির তেলের রং গাঢ় সোনালি, গন্ধ চোখে লাগার মতো ঝাঁঝালো। শীতে বোতলের নিচে সামান্য তলানি জমতে পারে, এটা স্বাভাবিক।",
      },
    ],
    faq: [
      { q: "তেলে কি ঝাঁঝ বেশি?", a: "হ্যাঁ, ঘানির তেলের ঝাঁঝ বাজারের রিফাইন্ড তেলের চেয়ে বেশি। ভর্তা ও আচারের জন্য এটাই চাওয়া হয়।" },
      { q: "বোতল কি পথে লিক হবে?", a: "প্রতিটি বোতল সিল করে আলাদা ব্যাগে প্যাক করা হয়। লিক হলে ছবি পাঠান, আমরা বদলে দেব।" },
    ],
    related: ["sundarban-honey", "chui-jhal", "himsagar-mango"],
    taste: {
      oneLine: "ঝাঁঝালো, গাঢ় সোনালি",
      levels: { pungent: 5, bitter: 2 },
      texture: "পাতলা, স্বচ্ছ সোনালি তেল",
      aroma: "নাকে লাগার মতো তীব্র সরিষার ঘ্রাণ",
      bestWith: ["আলু ভর্তা", "মাছ ভাজা", "আচার", "মুড়ি মাখা"],
    },
  },
  {
    slug: "chui-jhal",
    name: "তাজা চুইঝাল",
    short: "চাষির কাছ থেকে সরাসরি",
    category: "chui-jhal",
    art: "stem",
    badge: "অঞ্চলের বিশেষ",
    variants: [
      { label: "২৫০ গ্রাম", price: 220 },
      { label: "৫০০ গ্রাম", price: 420 },
      { label: "১ কেজি", price: 800, compareAt: 840 },
    ],
    defaultVariant: 1,
    summary:
      "খুলনা-সাতক্ষীরা অঞ্চলের চাষির কাছ থেকে আনা তাজা চুইঝালের কাণ্ড। মাংস বা মাছে দিলে ঝাল আর ঝাঁঝালো ঘ্রাণ আসে, ফ্রিজে ১ মাস ভালো থাকে। সারা দেশে ক্যাশ অন ডেলিভারি।",
    origin: "খুলনা-সাতক্ষীরা",
    facts: [
      { label: "উৎস", value: "খুলনা-সাতক্ষীরা" },
      { label: "অংশ", value: "কাণ্ড, খোসাসহ" },
      { label: "সংরক্ষণ", value: "কাগজে মুড়ে ফ্রিজে রাখুন, ১ মাস" },
    ],
    sections: [
      {
        q: "চুইঝাল কী?",
        a: "চুইঝাল একটি লতানো গাছের কাণ্ড, খুলনা, সাতক্ষীরা ও যশোর অঞ্চলে রান্নায় ব্যবহার হয়। মরিচের মতো ঝাল, তবে ঝাঁঝ আর ঘ্রাণ আলাদা।",
      },
      {
        q: "কতটুকু চুইঝাল দেব?",
        a: "১ কেজি মাংসে ১০০–১৫০ গ্রাম চুইঝাল যথেষ্ট। বেশি ঝাল চাইলে বাড়াতে পারেন।",
      },
    ],
    faq: [
      { q: "চুইঝাল কতদিন ভালো থাকে?", a: "কাগজে মুড়ে ফ্রিজে রাখলে প্রায় ১ মাস ভালো থাকে। টুকরো করে ফ্রিজারে রাখলে আরও বেশি দিন।" },
    ],
    related: ["mustard-oil", "sundarban-honey", "himsagar-mango"],
    taste: {
      oneLine: "ঝাল আর ঝাঁঝালো, কাঠের মতো ঘ্রাণ",
      levels: { spicy: 4, pungent: 4, bitter: 1 },
      texture: "রান্নার পর নরম, চিবিয়ে রস বের হয়",
      aroma: "ঝাঁঝালো, কাঠ আর মরিচের মিশ্র ঘ্রাণ",
      bestWith: ["গরুর মাংস", "খাসির মাংস", "হাঁস"],
    },
  },
];

/**
 * Pictures for the gallery. Until the owner adds real photos, each product
 * gets the four shots a buyer needs, with captions saying what to photograph.
 */
export function imagesFor(p: Product): ProductImage[] {
  if (p.images && p.images.length > 0) return p.images;
  return [
    { alt: p.name, caption: "পুরো পণ্য", art: p.art },
    {
      alt: `${p.name}, কাছ থেকে`,
      caption: "কাছ থেকে",
      art: p.art,
      closeUp: true,
    },
    { alt: `${p.name}, আকার বোঝাতে হাতে নিয়ে`, caption: "আকার" },
    { alt: `${p.name}, প্যাকিং`, caption: "প্যাকিং" },
  ];
}

export function getProduct(slug: string): Product | undefined {
  return products.find((p) => p.slug === slug);
}

export function getCategory(id: CategoryId): CategoryInfo {
  return categories.find((c) => c.id === id)!;
}

export function categoryLabel(id: CategoryId): string {
  return getCategory(id).label;
}

export function productsIn(id: CategoryId): Product[] {
  return products.filter((p) => p.category === id);
}

/** Lightweight card data that is safe to pass to client components. */
export type CardProduct = Pick<
  Product,
  | "slug"
  | "name"
  | "short"
  | "category"
  | "art"
  | "badge"
  | "variants"
  | "defaultVariant"
> & { tasteLine?: string; image?: string };

export function toCard(p: Product): CardProduct {
  const { slug, name, short, category, art, badge, variants, defaultVariant } =
    p;
  return {
    slug,
    name,
    short,
    category,
    art,
    badge,
    variants,
    defaultVariant,
    tasteLine: p.taste?.oneLine,
    image: p.images?.[0]?.src,
  };
}
