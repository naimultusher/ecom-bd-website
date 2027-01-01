"use client";

import { useEffect, useState } from "react";
import { Zap } from "lucide-react";
import { ProductCard } from "@/components/product/ProductCard";
import type { ProductCardData } from "@/types";

interface FlashSaleData {
  id: number;
  title: string;
  subtitle?: string | null;
  badge_text?: string | null;
  ends_at: string;
  items: ProductCardData[];
}

export function FlashSaleSection({ flashSale }: { flashSale: FlashSaleData }) {
  const [timeLeft, setTimeLeft] = useState({ h: "00", m: "00", s: "00" });

  useEffect(() => {
    const update = () => {
      const diff = Math.max(0, new Date(flashSale.ends_at).getTime() - Date.now());
      const h = Math.floor(diff / 3600000);
      const m = Math.floor((diff % 3600000) / 60000);
      const s = Math.floor((diff % 60000) / 1000);
      setTimeLeft({
        h: String(h).padStart(2, "0"),
        m: String(m).padStart(2, "0"),
        s: String(s).padStart(2, "0"),
      });
    };
    update();
    const id = setInterval(update, 1000);
    return () => clearInterval(id);
  }, [flashSale.ends_at]);

  return (
    <section className="max-w-7xl mx-auto px-4 mt-12">
      <div className="rounded-3xl bg-gradient-to-r from-[#FFF7ED] via-[#FFEDD5]/60 to-[#FFF7ED] border border-orange-200 p-5 md:p-7">
        <div className="grid grid-cols-1 lg:grid-cols-12 gap-6 items-center">
          {/* Left Countdown */}
          <div className="lg:col-span-3 space-y-3">
            <span className="inline-flex items-center gap-1.5 bg-[#F97316] text-white text-xs font-bold px-3 py-1 rounded-full">
              <Zap className="w-3.5 h-3.5 fill-current" />
              {flashSale.badge_text || "Happy Hour"}
            </span>
            <h2 className="text-2xl md:text-3xl font-extrabold text-[#111111] leading-tight">
              {flashSale.title}
            </h2>
            {flashSale.subtitle && (
              <p className="text-xs md:text-sm text-gray-600">{flashSale.subtitle}</p>
            )}
            <div className="pt-1">
              <p className="text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-2">
                Ending In
              </p>
              <div className="flex items-center gap-2">
                {[
                  { label: "HRS", val: timeLeft.h },
                  { label: "MIN", val: timeLeft.m },
                  { label: "SEC", val: timeLeft.s },
                ].map((unit) => (
                  <div
                    key={unit.label}
                    className="bg-[#0B0B0B] text-white rounded-xl w-14 py-2 text-center"
                  >
                    <p className="text-lg font-extrabold leading-none">{unit.val}</p>
                    <p className="text-[9px] text-orange-400 font-bold mt-1">{unit.label}</p>
                  </div>
                ))}
              </div>
            </div>
          </div>

          {/* Right Scrollable Flash Deal Cards */}
          <div className="lg:col-span-9 flex gap-3.5 overflow-x-auto no-scrollbar pb-2">
            {flashSale.items.map((item) => (
              <div key={item.id} className="w-[205px] shrink-0">
                <ProductCard product={item} flashPrice={item.flash_price} />
              </div>
            ))}
          </div>
        </div>
      </div>
    </section>
  );
}
