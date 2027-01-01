"use client";

import Link from "next/link";
import { Home, LayoutGrid, PackageSearch, ShoppingCart, User } from "lucide-react";
import { useEffect, useState } from "react";
import { useStore } from "@/store/useStore";

export function MobileBottomNav() {
  const [mounted, setMounted] = useState(false);
  const count = useStore((s) => s.count());
  const setCartOpen = useStore((s) => s.setCartOpen);

  useEffect(() => {
    setMounted(true);
  }, []);

  return (
    <nav className="md:hidden fixed bottom-0 inset-x-0 z-40 bg-[#0B0B0B] text-white border-t border-white/10 grid grid-cols-5 h-16">
      <Link href="/" className="flex flex-col items-center justify-center gap-0.5 text-[10px] hover:text-[#F97316]">
        <Home className="w-5 h-5" />
        <span>Home</span>
      </Link>
      <Link href="/shop" className="flex flex-col items-center justify-center gap-0.5 text-[10px] hover:text-[#F97316]">
        <LayoutGrid className="w-5 h-5" />
        <span>Shop</span>
      </Link>
      <button
        type="button"
        onClick={() => setCartOpen(true)}
        className="relative flex flex-col items-center justify-center gap-0.5 text-[10px] text-[#F97316]"
      >
        <ShoppingCart className="w-5 h-5" />
        {mounted && count > 0 && (
          <span className="absolute top-1.5 right-4 bg-[#F97316] text-white text-[9px] font-bold min-w-[16px] h-4 px-1 rounded-full flex items-center justify-center">
            {count}
          </span>
        )}
        <span>Cart</span>
      </button>
      <Link href="/order-tracking" className="flex flex-col items-center justify-center gap-0.5 text-[10px] hover:text-[#F97316]">
        <PackageSearch className="w-5 h-5" />
        <span>Track</span>
      </Link>
      <Link href="/account" className="flex flex-col items-center justify-center gap-0.5 text-[10px] hover:text-[#F97316]">
        <User className="w-5 h-5" />
        <span>Account</span>
      </Link>
    </nav>
  );
}
