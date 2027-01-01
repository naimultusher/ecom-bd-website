"use client";

import { useEffect, useState } from "react";
import Link from "next/link";
import { LogOut, Package, User } from "lucide-react";
import { api } from "@/lib/api";
import { PhoneOtpVerifier } from "@/components/auth/PhoneOtpVerifier";
import { formatBDT } from "@/lib/format";

export default function AccountPage() {
  const [token, setToken] = useState<string | null>(null);
  const [user, setUser] = useState<any>(null);
  const [orders, setOrders] = useState<any[]>([]);
  const [mode, setMode] = useState<"login" | "register">("login");
  const [form, setForm] = useState({ name: "", email: "", phone: "", password: "", password_confirmation: "" });
  const [error, setError] = useState<string | null>(null);
  const [otpConfig, setOtpConfig] = useState<{ enabled: boolean; require_on_signup: boolean }>({
    enabled: false,
    require_on_signup: false,
  });
  const [otpToken, setOtpToken] = useState<string | null>(null);

  useEffect(() => {
    api.get("/store-config").then((r) => {
      if (r.data.otp) {
        setOtpConfig({
          enabled: Boolean(r.data.otp.enabled),
          require_on_signup: Boolean(r.data.otp.require_on_signup),
        });
      }
    }).catch(() => {});
    const saved = localStorage.getItem("th_token");
    if (saved) {
      setToken(saved);
      api
        .get("/auth/me", { headers: { Authorization: `Bearer ${saved}` } })
        .then((r) => {
          setUser(r.data.user);
          setOrders(r.data.orders ?? []);
        })
        .catch(() => {
          localStorage.removeItem("th_token");
          setToken(null);
        });
    }
  }, []);

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setError(null);
    try {
      if (mode === "register" && otpConfig.enabled && otpConfig.require_on_signup && !otpToken) {
        setError("Please verify your mobile number with the 4-digit OTP before signing up.");
        return;
      }
      const endpoint = mode === "login" ? "/auth/login" : "/auth/register";
      const res = await api.post(endpoint, mode === "register" ? { ...form, otp_token: otpToken } : form);
      localStorage.setItem("th_token", res.data.token);
      setToken(res.data.token);
      setUser(res.data.user);
    } catch (err: any) {
      setError(
        err?.response?.data?.message ||
          (Object.values(err?.response?.data?.errors || {})[0] as string[])?.[0] ||
          "Authentication failed."
      );
    }
  };

  const logout = () => {
    localStorage.removeItem("th_token");
    setToken(null);
    setUser(null);
    setOrders([]);
  };

  if (token && user) {
    return (
      <div className="max-w-4xl mx-auto px-4 py-10 space-y-6">
        <div className="bg-[#0B0B0B] text-white rounded-2xl p-6 flex items-center justify-between">
          <div className="flex items-center gap-3">
            <div className="w-12 h-12 rounded-full bg-brand-gradient flex items-center justify-center">
              <User className="w-6 h-6" />
            </div>
            <div>
              <h1 className="text-xl font-extrabold">{user.name}</h1>
              <p className="text-xs text-gray-300">{user.email} • {user.phone}</p>
            </div>
          </div>
          <button onClick={logout} className="inline-flex items-center gap-1.5 text-xs font-bold bg-white/10 hover:bg-[#F97316] px-4 py-2 rounded-full transition">
            <LogOut className="w-3.5 h-3.5" /> Logout
          </button>
        </div>

        <div className="bg-white rounded-2xl border border-gray-200 p-6">
          <h2 className="text-lg font-extrabold flex items-center gap-2 mb-4">
            <Package className="w-5 h-5 text-[#F97316]" /> My Orders
          </h2>
          {orders.length === 0 ? (
            <p className="text-sm text-gray-500">No orders yet. You can also track guest orders via <Link href="/order-tracking" className="text-[#F97316] font-bold">Order Tracking</Link>.</p>
          ) : (
            <div className="space-y-3">
              {orders.map((o) => (
                <div key={o.id} className="border rounded-xl p-4 flex flex-wrap justify-between gap-2 text-sm">
                  <div>
                    <p className="font-bold">#{o.order_number}</p>
                    <p className="text-xs text-gray-500">{new Date(o.created_at).toLocaleDateString("en-GB")}</p>
                  </div>
                  <div className="text-right">
                    <p className="font-extrabold text-[#F97316]">{formatBDT(o.total_amount)}</p>
                    <span className="text-[11px] uppercase font-bold bg-[#DCFCE7] text-[#16A34A] px-2 py-0.5 rounded-full">{o.status}</span>
                  </div>
                </div>
              ))}
            </div>
          )}
        </div>
      </div>
    );
  }

  return (
    <div className="max-w-md mx-auto px-4 py-12">
      <div className="bg-white rounded-3xl border border-gray-200 p-8 space-y-5">
        <div className="text-center">
          <h1 className="text-2xl font-extrabold">{mode === "login" ? "Sign In" : "Create Account"}</h1>
          <p className="text-xs text-gray-500 mt-1">Account is optional — guest checkout works without login!</p>
        </div>

        <form onSubmit={handleSubmit} className="space-y-3">
          {mode === "register" && (
            <>
              <input required placeholder="Full Name" value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} className="w-full border rounded-xl px-4 py-2.5 text-sm" />
              <input required placeholder="BD Mobile (01XXXXXXXXX)" value={form.phone} onChange={(e) => setForm({ ...form, phone: e.target.value })} className="w-full border rounded-xl px-4 py-2.5 text-sm" />
              {otpConfig.enabled && otpConfig.require_on_signup && (
                <PhoneOtpVerifier
                  phone={form.phone}
                  purpose="register"
                  verifiedToken={otpToken}
                  onVerified={setOtpToken}
                />
              )}
            </>
          )}
          <input required placeholder={mode === "login" ? "Email or Phone" : "Email Address"} value={form.email} onChange={(e) => setForm({ ...form, email: e.target.value })} className="w-full border rounded-xl px-4 py-2.5 text-sm" />
          <input required type="password" placeholder="Password" value={form.password} onChange={(e) => setForm({ ...form, password: e.target.value })} className="w-full border rounded-xl px-4 py-2.5 text-sm" />
          {mode === "register" && (
            <input required type="password" placeholder="Confirm Password" value={form.password_confirmation} onChange={(e) => setForm({ ...form, password_confirmation: e.target.value })} className="w-full border rounded-xl px-4 py-2.5 text-sm" />
          )}
          {error && <p className="text-xs text-rose-600 font-semibold">{error}</p>}
          <button type="submit" className="w-full bg-[#F97316] hover:bg-[#EA580C] text-white font-bold py-3 rounded-xl text-sm">
            {mode === "login" ? "Sign In" : "Register"}
          </button>
        </form>

        <button onClick={() => setMode(mode === "login" ? "register" : "login")} className="w-full text-center text-xs font-bold text-[#F97316] hover:underline">
          {mode === "login" ? "Don't have an account? Register" : "Already have an account? Sign In"}
        </button>
      </div>
    </div>
  );
}
