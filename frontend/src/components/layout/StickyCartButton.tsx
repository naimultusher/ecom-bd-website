"use client";

import { useEffect, useState } from "react";
import { ShoppingBag } from "lucide-react";
import { formatBDT } from "@/lib/format";
import { useStore } from "@/store/useStore";

export function StickyCartButton() {
  const [mounted, setMounted] = useState(false);
  const count = useStore((s) => s.count());
  const subtotal = useStore((s) => s.subtotal());
  const setCartOpen = useStore((s) => s.setCartOpen);

  useEffect(() => {
    setMounted(true);
  }, []);

  if (!mounted) return null;

  return (
    <button
      type="button"
      onClick={() => setCartOpen(true)}
      aria-label={`Open cart: ${count} items, ${formatBDT(subtotal)}`}
      className="fixed right-0 top-1/2 -translate-y-1/2 z-40 group flex flex-col items-stretch rounded-l-2xl overflow-hidden shadow-2xl border border-r-0 border-black/10 transition-transform duration-200 hover:-translate-x-1 focus:outline-none"
    >
      <div className="bg-[#0B0B0B] text-white px-3 py-2.5 flex flex-col items-center justify-center gap-1 min-w-[74px]">
        <ShoppingBag className="w-5 h-5 text-[#F97316] group-hover:scale-110 transition-transform" />
        <span className="text-[11px] font-extrabold leading-none tracking-wide">
          {count} {count === 1 ? "ITEM" : "ITEMS"}
        </span>
      </div>
      <div className="bg-[#F97316] text-white px-3 py-1.5 text-center text-[11px] font-extrabold whitespace-nowrap">
        {formatBDT(subtotal)}
      </div>
    </button>
  );
}
