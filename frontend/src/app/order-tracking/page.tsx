"use client";

import { useState } from "react";
import { Loader2, PackageSearch, Truck } from "lucide-react";
import { api } from "@/lib/api";
import { formatBDT } from "@/lib/format";

const STEPS = ["Pending", "Confirmed", "Processing", "Shipped", "Delivered"];

export default function OrderTrackingPage() {
  const [phone, setPhone] = useState("");
  const [orderNumber, setOrderNumber] = useState("");
  const [loading, setLoading] = useState(false);
  const [orders, setOrders] = useState<any[] | null>(null);
  const [error, setError] = useState<string | null>(null);

  const handleTrack = async (e: React.FormEvent) => {
    e.preventDefault();
    setError(null);
    setLoading(true);
    try {
      const res = await api.post("/orders/track", {
        phone,
        order_number: orderNumber.trim() || undefined,
      });
      setOrders(res.data.orders ?? []);
    } catch (err: any) {
      setError(err?.response?.data?.message || "Please enter a valid 11-digit BD mobile number.");
      setOrders(null);
    } finally {
      setLoading(false);
    }
  };

  return (
    <div className="max-w-4xl mx-auto px-4 py-10">
      <div className="text-center mb-8">
        <span className="inline-flex items-center gap-1.5 bg-[#FFF7ED] text-[#F97316] border border-orange-200 text-xs font-bold px-3 py-1 rounded-full">
          <PackageSearch className="w-3.5 h-3.5" />
          Live Tracking
        </span>
        <h1 className="text-3xl font-extrabold text-[#111111] mt-3">
          Track Your <span className="text-brand-gradient">Order</span>
        </h1>
        <p className="text-sm text-gray-500 mt-1">
          Enter just your Bangladeshi mobile number (01XXXXXXXXX). Order number is optional.
        </p>
      </div>

      <form
        onSubmit={handleTrack}
        className="bg-white rounded-2xl border border-gray-200 p-5 md:p-6 grid grid-cols-1 md:grid-cols-12 gap-3 mb-8"
      >
        <input
          required
          value={phone}
          onChange={(e) => setPhone(e.target.value)}
          placeholder="Mobile Number (01XXXXXXXXX)"
          className="md:col-span-5 border border-gray-300 rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-[#F97316]"
        />
        <input
          value={orderNumber}
          onChange={(e) => setOrderNumber(e.target.value)}
          placeholder="Order Number (optional)"
          className="md:col-span-4 border border-gray-300 rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-[#F97316]"
        />
        <button
          type="submit"
          disabled={loading}
          className="md:col-span-3 bg-[#F97316] hover:bg-[#EA580C] text-white font-bold rounded-xl py-3 text-sm flex items-center justify-center gap-2 transition"
        >
          {loading ? <Loader2 className="w-4 h-4 animate-spin" /> : "Track Now"}
        </button>
      </form>

      {error && (
        <div className="bg-rose-50 border border-rose-200 text-rose-700 text-sm font-semibold rounded-xl p-4 mb-6">
          {error}
        </div>
      )}

      {orders !== null && orders.length === 0 && (
        <div className="bg-[#F8F9FA] rounded-2xl border border-gray-200 p-10 text-center text-sm text-gray-600">
          No orders found matching this phone number.
        </div>
      )}

      {orders && orders.length > 0 && (
        <div className="space-y-6">
          {orders.map((order) => (
            <div key={order.order_number} className="bg-white rounded-2xl border border-gray-200 p-6 space-y-5">
              <div className="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 pb-4">
                <div>
                  <p className="text-lg font-extrabold text-[#111111]">#{order.order_number}</p>
                  <p className="text-xs text-gray-500">
                    Address (masked): {order.masked_address} • Phone: {order.customer_phone_masked}
                  </p>
                </div>
                <span className="bg-[#DCFCE7] text-[#16A34A] text-xs font-bold px-3 py-1 rounded-full uppercase">
                  {order.status_label}
                </span>
              </div>

              {/* Status Timeline */}
              {order.timeline_step > 0 && (
                <div className="grid grid-cols-5 gap-2">
                  {STEPS.map((label, idx) => {
                    const done = order.timeline_step >= idx + 1;
                    return (
                      <div key={label} className="text-center">
                        <div
                          className={`h-2 rounded-full mb-2 ${
                            done ? "bg-[#F97316]" : "bg-gray-200"
                          }`}
                        />
                        <span className={`text-[11px] font-bold ${done ? "text-[#111111]" : "text-gray-400"}`}>
                          {label}
                        </span>
                      </div>
                    );
                  })}
                </div>
              )}

              {order.courier_tracking_code && (
                <div className="bg-[#FFF7ED] border border-orange-200 rounded-xl px-4 py-3 text-xs flex items-center gap-2">
                  <Truck className="w-4 h-4 text-[#F97316]" />
                  <span>
                    Courier: <strong>{order.courier_provider?.toUpperCase()}</strong> • Tracking Code:{" "}
                    <strong className="text-[#EA580C]">{order.courier_tracking_code}</strong>
                  </span>
                </div>
              )}

              <div className="space-y-2">
                {order.items.map((item: any, idx: number) => (
                  <div key={idx} className="flex items-center justify-between text-sm">
                    <span className="text-gray-700">
                      {item.quantity}× {item.product_name}
                      {item.variant_title ? ` (${item.variant_title})` : ""}
                    </span>
                    <span className="font-bold">{formatBDT(item.line_total)}</span>
                  </div>
                ))}
              </div>

              <div className="flex flex-wrap justify-between gap-2 pt-3 border-t border-gray-100 text-sm font-bold">
                <span>Total: {formatBDT(order.total_amount)}</span>
                <span className="text-[#16A34A]">Paid: {formatBDT(order.paid_amount)}</span>
                <span className="text-[#F97316]">COD Due: {formatBDT(order.due_amount)}</span>
              </div>
            </div>
          ))}
        </div>
      )}
    </div>
  );
}
