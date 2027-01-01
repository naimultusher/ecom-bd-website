"use client";

import { useRef, useState } from "react";
import Link from "next/link";
import { ChevronLeft, ChevronRight } from "lucide-react";
import { ProductCard } from "@/components/product/ProductCard";
import type { ProductCardData } from "@/types";

interface TabDef {
  key: string;
  label: string;
  products: ProductCardData[];
}

export function TabbedProductCarousel({
  blackTitle,
  gradientTitle,
  tabs,
  viewAllHref = "/shop",
}: {
  blackTitle: string;
  gradientTitle: string;
  tabs: TabDef[];
  viewAllHref?: string;
}) {
  const [activeKey, setActiveKey] = useState(tabs[0]?.key ?? "");
  const trackRef = useRef<HTMLDivElement>(null);

  const currentTab = tabs.find((t) => t.key === activeKey) ?? tabs[0];
  const products = currentTab?.products ?? [];

  if (products.length === 0) return null;

  const scroll = (dir: "left" | "right") => {
    if (!trackRef.current) return;
    trackRef.current.scrollBy({
      left: dir === "left" ? -480 : 480,
      behavior: "smooth",
    });
  };

  return (
    <section className="max-w-7xl mx-auto px-4 mt-12">
      <div className="flex flex-col md:flex-row md:items-center justify-between gap-3 mb-5">
        <h2 className="text-2xl md:text-[26px] font-extrabold tracking-tight text-[#111111]">
          {blackTitle}{" "}
          <span className="text-brand-gradient">{gradientTitle}</span>
        </h2>

        <div className="flex items-center gap-2 overflow-x-auto no-scrollbar">
          {tabs.length > 1 &&
            tabs.map((tab) => (
              <button
                key={tab.key}
                type="button"
                onClick={() => setActiveKey(tab.key)}
                className={`px-4 py-1.5 rounded-full text-xs font-bold transition shrink-0 ${
                  activeKey === tab.key
                    ? "bg-[#111111] text-white"
                    : "bg-gray-100 text-gray-700 hover:bg-gray-200"
                }`}
              >
                {tab.label}
              </button>
            ))}
          <Link
            href={viewAllHref}
            className="text-xs font-bold text-[#F97316] hover:underline shrink-0 ml-2"
          >
            View All →
          </Link>
        </div>
      </div>

      <div className="relative">
        <div
          ref={trackRef}
          className="grid grid-flow-col auto-cols-[calc(50%-6px)] sm:auto-cols-[calc(33.33%-8px)] lg:auto-cols-[calc(20%-11.2px)] gap-3.5 overflow-x-auto no-scrollbar scroll-smooth pb-1"
        >
          {products.map((product) => (
            <ProductCard key={product.id} product={product} />
          ))}
        </div>

        <button
          type="button"
          onClick={() => scroll("left")}
          className="hidden md:flex absolute -left-3 top-1/2 -translate-y-1/2 w-9 h-9 rounded-full bg-white shadow-lg border border-gray-200 items-center justify-center hover:bg-[#F97316] hover:text-white transition"
          aria-label="Scroll left"
        >
          <ChevronLeft className="w-5 h-5" />
        </button>
        <button
          type="button"
          onClick={() => scroll("right")}
          className="hidden md:flex absolute -right-3 top-1/2 -translate-y-1/2 w-9 h-9 rounded-full bg-white shadow-lg border border-gray-200 items-center justify-center hover:bg-[#F97316] hover:text-white transition"
          aria-label="Scroll right"
        >
          <ChevronRight className="w-5 h-5" />
        </button>
      </div>
    </section>
  );
}
