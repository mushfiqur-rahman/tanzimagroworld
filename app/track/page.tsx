import type { Metadata } from "next";
import Link from "next/link";
import { Suspense } from "react";
import { TrackView } from "@/components/track-view";

export const metadata: Metadata = {
  title: "অর্ডার ট্র্যাক করুন",
  description: "অর্ডার নম্বর আর মোবাইল নম্বর দিয়ে আপনার অর্ডার কোন ধাপে আছে দেখুন: যাচাই, প্যাক, কুরিয়ার, পথে, ডেলিভারি।",
  alternates: { canonical: "/track" },
};

export default function TrackPage({ searchParams }: PageProps<"/track">) {
  return (
    <div className="wrap">
      <nav className="crumbs" aria-label="আপনি এখানে আছেন">
        <ol>
          <li><Link href="/">হোম</Link></li>
          <li aria-current="page">অর্ডার ট্র্যাক</li>
        </ol>
      </nav>
      <header className="cat-head">
        <h1>অর্ডার ট্র্যাক করুন</h1>
        <p className="lead">অর্ডার নম্বর আর মোবাইল নম্বর দিন। অর্ডার যাচাই, প্যাক, কুরিয়ারে দেওয়া, পথে আর ডেলিভারি, প্রতিটি ধাপ সময়সহ দেখাবে।</p>
      </header>
      <Suspense fallback={null}>
        <Track searchParams={searchParams} />
      </Suspense>
    </div>
  );
}

async function Track({ searchParams }: { searchParams: PageProps<"/track">["searchParams"] }) {
  const raw = (await searchParams).order;
  const order = typeof raw === "string" ? raw.slice(0, 20) : "";
  return <TrackView initialOrder={order} />;
}
