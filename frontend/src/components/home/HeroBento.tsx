"use client";

import { useEffect, useState } from "react";
import Link from "next/link";
import { ChevronLeft, ChevronRight } from "lucide-react";
import type { Banner } from "@/types";

export function HeroBento({
  sliders,
  sideTop,
  sideBottom,
}: {
  sliders: Banner[];
  sideTop?: Banner | null;
  sideBottom?: Banner | null;
}) {
  const [index, setIndex] = useState(0);

  useEffect(() => {
    if (sliders.length <= 1) return;
    const t = setInterval(() => {
      setIndex((i) => (i + 1) % sliders.length);
    }, 5000);
    return () => clearInterval(t);
  }, [sliders.length]);

  const current = sliders[index];

  return (
    <section className="max-w-7xl mx-auto px-4 pt-5">
      <div className="grid grid-cols-1 lg:grid-cols-12 gap-4">
        {/* Left wide auto-playing hero slider (~70%) */}
        <div className="lg:col-span-8 relative rounded-2xl overflow-hidden bg-[#0B0B0B] aspect-[16/9] lg:aspect-[16/7.8]">
          {current ? (
            <Link href={current.link_url || "/shop"} className="block w-full h-full">
              <img
                src={current.image}
                alt={current.title}
                className="w-full h-full object-cover"
              />
              <div className="absolute inset-0 bg-gradient-to-t from-black/70 via-black/15 to-transparent flex flex-col justify-end p-6 md:p-8">
                <span className="inline-block w-fit bg-[#F97316] text-white text-[11px] font-bold px-3 py-1 rounded-full mb-2">
                  Official BD Offer
                </span>
                <h1 className="text-xl md:text-3xl font-extrabold text-white max-w-xl leading-tight">
                  {current.title}
                </h1>
                {current.subtitle && (
                  <p className="text-xs md:text-sm text-gray-200 mt-1.5 max-w-lg">
                    {current.subtitle}
                  </p>
                )}
                {current.cta_text && (
                  <span className="mt-3 w-fit bg-[#F97316] hover:bg-[#EA580C] text-white text-xs md:text-sm font-bold px-5 py-2 rounded-full transition">
                    {current.cta_text}
                  </span>
                )}
              </div>
            </Link>
          ) : (
            <div className="w-full h-full flex items-center justify-center text-white p-8">
              <h1 className="text-3xl font-extrabold">TechHaat BD — Flagship Tech Deals</h1>
            </div>
          )}

          {sliders.length > 1 && (
            <>
              <button
                type="button"
                onClick={() => setIndex((i) => (i - 1 + sliders.length) % sliders.length)}
                className="absolute left-3 top-1/2 -translate-y-1/2 w-9 h-9 rounded-full bg-black/50 hover:bg-[#F97316] text-white flex items-center justify-center transition"
                aria-label="Previous slide"
              >
                <ChevronLeft className="w-5 h-5" />
              </button>
              <button
                type="button"
                onClick={() => setIndex((i) => (i + 1) % sliders.length)}
                className="absolute right-3 top-1/2 -translate-y-1/2 w-9 h-9 rounded-full bg-black/50 hover:bg-[#F97316] text-white flex items-center justify-center transition"
                aria-label="Next slide"
              >
                <ChevronRight className="w-5 h-5" />
              </button>
              <div className="absolute bottom-3 left-1/2 -translate-x-1/2 flex gap-1.5">
                {sliders.map((_, i) => (
                  <button
                    key={i}
                    type="button"
                    onClick={() => setIndex(i)}
                    className={`h-1.5 rounded-full transition-all ${
                      i === index ? "w-6 bg-[#F97316]" : "w-1.5 bg-white/50"
                    }`}
                    aria-label={`Slide ${i + 1}`}
                  />
                ))}
              </div>
            </>
          )}
        </div>

        {/* Right 2 stacked promotional banners (~30%) */}
        <div className="lg:col-span-4 grid grid-cols-2 lg:grid-cols-1 gap-4">
          {[sideTop, sideBottom].map((banner, i) =>
            banner ? (
              <Link
                key={banner.id}
                href={banner.link_url || "/shop"}
                className="relative rounded-2xl overflow-hidden bg-[#111111] aspect-[16/9] lg:aspect-auto lg:h-full group"
              >
                <img
                  src={banner.image}
                  alt={banner.title}
                  className="w-full h-full object-cover group-hover:scale-105 transition duration-300"
                />
                <div className="absolute inset-0 bg-gradient-to-t from-black/75 to-transparent flex flex-col justify-end p-4">
                  <p className="text-sm md:text-base font-extrabold text-white leading-tight">
                    {banner.title}
                  </p>
                  {banner.subtitle && (
                    <p className="text-[11px] text-gray-200 mt-0.5">{banner.subtitle}</p>
                  )}
                </div>
              </Link>
            ) : (
              <div
                key={i}
                className="rounded-2xl bg-gradient-to-br from-[#F97316] to-[#7C3AED] p-5 flex flex-col justify-end text-white"
              >
                <p className="font-bold text-lg">{i === 0 ? "Audio Fest" : "Exchange Offer"}</p>
                <p className="text-xs opacity-90">Limited time deal</p>
              </div>
            )
          )}
        </div>
      </div>
    </section>
  );
}
