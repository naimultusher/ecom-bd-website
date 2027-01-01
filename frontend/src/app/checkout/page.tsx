"use client";

import { useEffect, useState } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { CheckCircle2, Loader2, ShieldCheck, Tag, Truck } from "lucide-react";
import { api } from "@/lib/api";
import { PhoneOtpVerifier } from "@/components/auth/PhoneOtpVerifier";
import { formatBDT, getSessionId, isValidBdPhone, normalizeBdPhone } from "@/lib/format";
import { useStore } from "@/store/useStore";
import type { PaymentMethodConfig } from "@/types";

interface District {
  id: number;
  name: string;
  bn_name: string;
  zone: string;
  delivery_charge: number;
}

interface Thana {
  id: number;
  name: string;
  bn_name: string | null;
  effective_delivery_charge: number;
  effective_zone: string;
}

export default function CheckoutPage() {
  const router = useRouter();
  const { items, subtotal, clearCart } = useStore();

  const [districts, setDistricts] = useState<District[]>([]);
  const [thanas, setThanas] = useState<Thana[]>([]);
  const [paymentMethods, setPaymentMethods] = useState<PaymentMethodConfig[]>([]);
  const [otpConfig, setOtpConfig] = useState<{ enabled: boolean; require_on_checkout: boolean }>({
    enabled: false,
    require_on_checkout: false,
  });
  const [otpToken, setOtpToken] = useState<string | null>(null);

  const [form, setForm] = useState({
    customer_name: "",
    customer_phone: "",
    customer_email: "",
    district_id: "",
    thana_id: "",
    shipping_address: "",
    order_note: "",
    payment_method: "cod",
  });

  const [deliveryCharge, setDeliveryCharge] = useState(70);
  const [couponCode, setCouponCode] = useState("");
  const [appliedCoupon, setAppliedCoupon] = useState<{
    code: string;
    discount: number;
    free_delivery: boolean;
  } | null>(null);
  const [couponMsg, setCouponMsg] = useState<string | null>(null);
  const [submitting, setSubmitting] = useState(false);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    api.get("/districts").then((r) => setDistricts(r.data.districts ?? []));
    api.get("/store-config").then((r) => {
      const methods: PaymentMethodConfig[] = r.data.payment_methods ?? [];
      setPaymentMethods(methods);
      if (r.data.otp) {
        setOtpConfig({
          enabled: Boolean(r.data.otp.enabled),
          require_on_checkout: Boolean(r.data.otp.require_on_checkout),
        });
      }
      const def = methods.find((m) => m.is_default) ?? methods[0];
      if (def) setForm((prev) => ({ ...prev, payment_method: def.key }));
    });
  }, []);

  useEffect(() => {
    if (!form.district_id) {
      setThanas([]);
      return;
    }
    api.get(`/districts/${form.district_id}/thanas`).then((r) => {
      setThanas(r.data.thanas ?? []);
      setDeliveryCharge(Number(r.data.district?.delivery_charge ?? 130));
      setForm((prev) => ({ ...prev, thana_id: "" }));
    });
  }, [form.district_id]);

  useEffect(() => {
    if (!form.thana_id) return;
    const t = thanas.find((x) => String(x.id) === form.thana_id);
    if (t) setDeliveryCharge(Number(t.effective_delivery_charge));
  }, [form.thana_id, thanas]);

  // Debounced Incomplete / Abandoned Checkout capture
  useEffect(() => {
    if (!isValidBdPhone(form.customer_phone) || items.length === 0) return;
    const timer = setTimeout(() => {
      api
        .post("/incomplete-orders", {
          session_id: getSessionId(),
          customer_name: form.customer_name || null,
          customer_phone: normalizeBdPhone(form.customer_phone),
          district_id: form.district_id ? Number(form.district_id) : null,
          thana_id: form.thana_id ? Number(form.thana_id) : null,
          shipping_address: form.shipping_address || null,
          cart_items: items,
          estimated_total: subtotal() + deliveryCharge,
          coupon_code: appliedCoupon?.code || null,
        })
        .catch(() => {});
    }, 1200);
    return () => clearTimeout(timer);
  }, [form.customer_phone, form.customer_name, form.district_id, form.thana_id, form.shipping_address, items, appliedCoupon, deliveryCharge, subtotal]);

  const applyCoupon = async () => {
    setCouponMsg(null);
    if (!couponCode.trim()) return;
    try {
      const res = await api.post("/coupons/validate", {
        code: couponCode.trim(),
        subtotal: subtotal(),
        delivery_charge: deliveryCharge,
        phone: form.customer_phone || undefined,
      });
      setAppliedCoupon({
        code: res.data.code,
        discount: Number(res.data.discount),
        free_delivery: Boolean(res.data.free_delivery),
      });
      setCouponMsg(res.data.message);
    } catch (err: any) {
      setAppliedCoupon(null);
      setCouponMsg(
        err?.response?.data?.errors?.coupon_code?.[0] || "Invalid coupon code."
      );
    }
  };

  const cartSub = subtotal();
  const effectiveDelivery = appliedCoupon?.free_delivery ? 0 : deliveryCharge;
  const discount = appliedCoupon && !appliedCoupon.free_delivery ? appliedCoupon.discount : 0;
  const grandTotal = Math.max(0, cartSub - discount + effectiveDelivery);

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setError(null);
    if (!isValidBdPhone(form.customer_phone)) {
      setError("Please enter a valid Bangladeshi mobile number (01XXXXXXXXX).");
      return;
    }
    if (otpConfig.enabled && otpConfig.require_on_checkout && !otpToken) {
      setError("Please verify your mobile number with the 4-digit OTP before placing your order.");
      return;
    }
    if (!form.district_id || !form.thana_id) {
      setError("Please select both District and Thana.");
      return;
    }

    setSubmitting(true);
    try {
      const res = await api.post("/checkout", {
        customer_name: form.customer_name,
        customer_phone: normalizeBdPhone(form.customer_phone),
        customer_email: form.customer_email || null,
        district_id: Number(form.district_id),
        thana_id: Number(form.thana_id),
        shipping_address: form.shipping_address,
        order_note: form.order_note || null,
        payment_method: form.payment_method,
        coupon_code: appliedCoupon?.code || null,
        otp_token: otpToken,
        session_id: getSessionId(),
        items: items.map((i) => ({
          product_id: i.product_id,
          variant_id: i.variant_id ?? null,
          quantity: i.quantity,
        })),
      });

      clearCart();
      if (res.data.payment_redirect_url) {
        window.location.href = res.data.payment_redirect_url;
        return;
      }
      router.push(`/order-success/${res.data.order_number}`);
    } catch (err: any) {
      const firstErr =
        err?.response?.data?.message ||
        (Object.values(err?.response?.data?.errors || {})[0] as string[])?.[0] ||
        "Could not place your order. Please verify your details.";
      setError(firstErr);
    } finally {
      setSubmitting(false);
    }
  };

  if (items.length === 0) {
    return (
      <div className="max-w-3xl mx-auto px-4 py-20 text-center space-y-4">
        <h1 className="text-2xl font-extrabold text-[#111111]">Your Cart is Empty</h1>
        <p className="text-sm text-gray-500">Add a product to proceed with fast guest checkout.</p>
        <Link href="/shop" className="inline-block bg-[#F97316] text-white font-bold px-6 py-3 rounded-full text-sm">
          Continue Shopping
        </Link>
      </div>
    );
  }

  return (
    <div className="max-w-7xl mx-auto px-4 py-8">
      <h1 className="text-2xl md:text-3xl font-extrabold text-[#111111] mb-6">
        Express Guest <span className="text-brand-gradient">Checkout</span>
      </h1>

      <form onSubmit={handleSubmit} className="grid grid-cols-1 lg:grid-cols-12 gap-8">
        {/* Left: Shipping & Payment Form */}
        <div className="lg:col-span-7 space-y-6">
          <div className="bg-white rounded-2xl border border-gray-200 p-6 space-y-4">
            <h2 className="text-base font-extrabold text-[#111111]">1. Delivery Information</h2>
            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label className="text-xs font-bold text-gray-700 block mb-1">Full Name *</label>
                <input
                  required
                  value={form.customer_name}
                  onChange={(e) => setForm({ ...form, customer_name: e.target.value })}
                  placeholder="e.g., Tanvir Ahmed"
                  className="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:border-[#F97316]"
                />
              </div>
              <div>
                <label className="text-xs font-bold text-gray-700 block mb-1">Mobile Number (BD) *</label>
                <input
                  required
                  value={form.customer_phone}
                  onChange={(e) => setForm({ ...form, customer_phone: e.target.value })}
                  placeholder="01XXXXXXXXX"
                  className="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:border-[#F97316]"
                />
              </div>
            </div>

            {otpConfig.enabled && otpConfig.require_on_checkout && (
              <PhoneOtpVerifier
                phone={form.customer_phone}
                purpose="checkout"
                verifiedToken={otpToken}
                onVerified={setOtpToken}
              />
            )}

            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label className="text-xs font-bold text-gray-700 block mb-1">District *</label>
                <select
                  required
                  value={form.district_id}
                  onChange={(e) => setForm({ ...form, district_id: e.target.value })}
                  className="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm bg-white focus:outline-none focus:border-[#F97316]"
                >
                  <option value="">Select District</option>
                  {districts.map((d) => (
                    <option key={d.id} value={d.id}>
                      {d.name} ({d.bn_name}) — ৳{d.delivery_charge}
                    </option>
                  ))}
                </select>
              </div>
              <div>
                <label className="text-xs font-bold text-gray-700 block mb-1">Thana / Upazila *</label>
                <select
                  required
                  value={form.thana_id}
                  onChange={(e) => setForm({ ...form, thana_id: e.target.value })}
                  disabled={!form.district_id}
                  className="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm bg-white focus:outline-none focus:border-[#F97316] disabled:bg-gray-100"
                >
                  <option value="">Select Thana</option>
                  {thanas.map((t) => (
                    <option key={t.id} value={t.id}>
                      {t.name} {t.bn_name ? `(${t.bn_name})` : ""} — ৳{t.effective_delivery_charge}
                    </option>
                  ))}
                </select>
              </div>
            </div>

            <div>
              <label className="text-xs font-bold text-gray-700 block mb-1">Full Street Address *</label>
              <textarea
                required
                rows={2}
                value={form.shipping_address}
                onChange={(e) => setForm({ ...form, shipping_address: e.target.value })}
                placeholder="House, Road, Block, Landmark..."
                className="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:border-[#F97316]"
              />
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label className="text-xs font-bold text-gray-700 block mb-1">Email (Optional)</label>
                <input
                  type="email"
                  value={form.customer_email}
                  onChange={(e) => setForm({ ...form, customer_email: e.target.value })}
                  placeholder="you@example.com"
                  className="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:border-[#F97316]"
                />
              </div>
              <div>
                <label className="text-xs font-bold text-gray-700 block mb-1">Order Note (Optional)</label>
                <input
                  value={form.order_note}
                  onChange={(e) => setForm({ ...form, order_note: e.target.value })}
                  placeholder="Preferred delivery time..."
                  className="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:border-[#F97316]"
                />
              </div>
            </div>
          </div>

          {/* Dynamic Payment Methods (controlled by Admin Panel) */}
          <div className="bg-white rounded-2xl border border-gray-200 p-6 space-y-3">
            <h2 className="text-base font-extrabold text-[#111111]">2. Payment Method</h2>
            <div className="space-y-2.5">
              {paymentMethods.map((m) => (
                <label
                  key={m.key}
                  className={`flex items-start gap-3 p-4 rounded-xl border-2 cursor-pointer transition ${
                    form.payment_method === m.key
                      ? "border-[#F97316] bg-[#FFF7ED]"
                      : "border-gray-200 hover:border-gray-300"
                  }`}
                >
                  <input
                    type="radio"
                    name="payment_method"
                    checked={form.payment_method === m.key}
                    onChange={() => setForm({ ...form, payment_method: m.key })}
                    className="mt-1 accent-[#F97316]"
                  />
                  <div>
                    <p className="text-sm font-bold text-[#111111]">{m.config?.title || m.label}</p>
                    {m.config?.description && (
                      <p className="text-xs text-gray-600 mt-0.5">{m.config.description}</p>
                    )}
                  </div>
                </label>
              ))}
            </div>
          </div>
        </div>

        {/* Right: Order Summary */}
        <div className="lg:col-span-5">
          <div className="sticky top-[112px] bg-[#F8F9FA] rounded-2xl border border-gray-200 p-6 space-y-5">
            <h2 className="text-base font-extrabold text-[#111111]">Order Summary</h2>
            <div className="space-y-3 max-h-64 overflow-y-auto pr-1">
              {items.map((item) => (
                <div key={item.key} className="flex items-center gap-3">
                  <img
                    src={item.thumbnail || "https://placehold.co/64x64?text=Item"}
                    alt={item.name}
                    className="w-12 h-12 rounded-lg object-cover bg-white border"
                  />
                  <div className="flex-1 min-w-0">
                    <p className="text-xs font-bold truncate">{item.name}</p>
                    <p className="text-[11px] text-gray-500">
                      {item.variant_title ? `${item.variant_title} • ` : ""}Qty: {item.quantity}
                    </p>
                  </div>
                  <span className="text-xs font-bold">{formatBDT(item.unit_price * item.quantity)}</span>
                </div>
              ))}
            </div>

            {/* Coupon Input */}
            <div className="pt-2 border-t border-gray-200">
              <div className="flex gap-2">
                <div className="relative flex-1">
                  <Tag className="w-3.5 h-3.5 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2" />
                  <input
                    value={couponCode}
                    onChange={(e) => setCouponCode(e.target.value.toUpperCase())}
                    placeholder="Coupon (WELCOME500 / TECH10)"
                    className="w-full bg-white border border-gray-300 rounded-xl pl-8 pr-3 py-2 text-xs font-semibold"
                  />
                </div>
                <button
                  type="button"
                  onClick={applyCoupon}
                  className="bg-[#111111] hover:bg-[#F97316] text-white text-xs font-bold px-4 rounded-xl transition"
                >
                  Apply
                </button>
              </div>
              {couponMsg && (
                <p className={`text-xs mt-1.5 font-semibold ${appliedCoupon ? "text-[#16A34A]" : "text-rose-600"}`}>
                  {couponMsg}
                </p>
              )}
            </div>

            <div className="space-y-2 text-sm border-t border-gray-200 pt-4">
              <div className="flex justify-between">
                <span className="text-gray-600">Subtotal</span>
                <span className="font-bold">{formatBDT(cartSub)}</span>
              </div>
              <div className="flex justify-between">
                <span className="text-gray-600 flex items-center gap-1">
                  <Truck className="w-3.5 h-3.5 text-[#F97316]" /> Delivery Charge
                </span>
                <span className="font-bold">
                  {effectiveDelivery === 0 ? (
                    <span className="text-[#16A34A]">FREE</span>
                  ) : (
                    formatBDT(effectiveDelivery)
                  )}
                </span>
              </div>
              {discount > 0 && (
                <div className="flex justify-between text-[#16A34A]">
                  <span>Coupon Discount ({appliedCoupon?.code})</span>
                  <span className="font-bold">-{formatBDT(discount)}</span>
                </div>
              )}
              <div className="flex justify-between text-lg font-extrabold border-t border-gray-300 pt-3">
                <span>Total Payable</span>
                <span className="text-[#F97316]">{formatBDT(grandTotal)}</span>
              </div>
            </div>

            {error && (
              <div className="bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold rounded-xl px-4 py-3">
                {error}
              </div>
            )}

            <button
              type="submit"
              disabled={submitting}
              className="w-full bg-[#F97316] hover:bg-[#EA580C] disabled:opacity-60 text-white font-extrabold py-3.5 rounded-xl text-sm flex items-center justify-center gap-2 transition"
            >
              {submitting ? (
                <>
                  <Loader2 className="w-4 h-4 animate-spin" />
                  Confirming Order...
                </>
              ) : (
                <>
                  <CheckCircle2 className="w-4 h-4" />
                  Place Order — {formatBDT(grandTotal)}
                </>
              )}
            </button>

            <p className="text-[11px] text-gray-500 flex items-center justify-center gap-1">
              <ShieldCheck className="w-3.5 h-3.5 text-[#16A34A]" />
              Server-verified pricing • Instant SMS & WhatsApp notification
            </p>
          </div>
        </div>
      </form>
    </div>
  );
}
