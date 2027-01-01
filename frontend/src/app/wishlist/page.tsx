"use client";

import { useState } from "react";
import Link from "next/link";
import { Bell, CheckCircle2, Loader2 } from "lucide-react";
import { api } from "@/lib/api";
import { getSessionId } from "@/lib/format";
import { ProductCard } from "@/components/product/ProductCard";
import { useStore } from "@/store/useStore";

export default function WishlistPage() {
  const wishlist = useStore((s) => s.wishlist);
  const [name, setName] = useState("");
  const [phone, setPhone] = useState("");
  const [saving, setSaving] = useState(false);
  const [savedMsg, setSavedMsg] = useState<string | null>(null);
  const [error, setError] = useState<string | null>(null);

  const handleSaveAlert = async (e: React.FormEvent) => {
    e.preventDefault();
    setError(null);
    setSavedMsg(null);
    setSaving(true);
    try {
      const token =
        typeof window !== "undefined" ? localStorage.getItem("th_token") : null;
      const res = await api.post(
        "/wishlist/contact",
        {
          session_id: getSessionId(),
          customer_name: name,
          customer_phone: phone,
          product_ids: wishlist.map((p) => p.id),
        },
        token ? { headers: { Authorization: `Bearer ${token}` } } : undefined
      );
      setSavedMsg(res.data.message);
    } catch (err: any) {
      setError(
        err?.response?.data?.message ||
          "Please enter a valid 11-digit BD mobile number (01XXXXXXXXX)."
      );
    } finally {
      setSaving(false);
    }
  };

  return (
    <div className="max-w-7xl mx-auto px-4 py-10 space-y-6">
      <h1 className="text-3xl font-extrabold text-[#111111]">
        My <span className="text-brand-gradient">Wishlist</span>
      </h1>

      {wishlist.length === 0 ? (
        <div className="bg-[#F8F9FA] rounded-2xl border border-gray-200 p-12 text-center space-y-3">
          <p className="text-gray-600 text-sm">Your wishlist is empty.</p>
          <Link
            href="/shop"
            className="inline-block bg-[#F97316] text-white font-bold px-6 py-2.5 rounded-full text-sm"
          >
            Discover Products
          </Link>
        </div>
      ) : (
        <>
          {/* Price-Drop / Callback Lead Capture Bar */}
          <form
            onSubmit={handleSaveAlert}
            className="bg-[#FFF7ED] border border-orange-200 rounded-2xl p-5 flex flex-col lg:flex-row lg:items-end gap-3"
          >
            <div className="flex-1">
              <p className="text-sm font-extrabold text-[#111111] flex items-center gap-1.5">
                <Bell className="w-4 h-4 text-[#F97316]" />
                Want a discount or stock update on these items?
              </p>
              <p className="text-xs text-gray-600 mt-0.5">
                Leave your name and phone number — our team can call or WhatsApp you a special offer!
              </p>
            </div>
            <input
              required
              value={name}
              onChange={(e) => setName(e.target.value)}
              placeholder="Your Name"
              className="bg-white border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm lg:w-48"
            />
            <input
              required
              value={phone}
              onChange={(e) => setPhone(e.target.value)}
              placeholder="01XXXXXXXXX"
              className="bg-white border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm lg:w-48"
            />
            <button
              type="submit"
              disabled={saving}
              className="bg-[#F97316] hover:bg-[#EA580C] text-white font-bold px-5 py-2.5 rounded-xl text-sm inline-flex items-center justify-center gap-1.5 shrink-0"
            >
              {saving && <Loader2 className="w-4 h-4 animate-spin" />}
              Notify Me
            </button>
          </form>
          {savedMsg && (
            <p className="text-xs font-bold text-[#16A34A] flex items-center gap-1.5">
              <CheckCircle2 className="w-4 h-4" />
              {savedMsg}
            </p>
          )}
          {error && <p className="text-xs font-bold text-rose-600">{error}</p>}

          <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4">
            {wishlist.map((p) => (
              <ProductCard key={p.id} product={p} />
            ))}
          </div>
        </>
      )}
    </div>
  );
}
