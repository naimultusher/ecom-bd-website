"use client";

import { useState } from "react";
import { CheckCircle2, Loader2 } from "lucide-react";
import { api } from "@/lib/api";

export function InquiryForm({ type }: { type: "contact" | "complaint" | "corporate" }) {
  const [form, setForm] = useState({
    name: "",
    phone: "",
    email: "",
    company_name: "",
    order_number: "",
    subject: "",
    message: "",
  });
  const [loading, setLoading] = useState(false);
  const [done, setDone] = useState<string | null>(null);
  const [error, setError] = useState<string | null>(null);

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setError(null);
    setDone(null);
    setLoading(true);
    try {
      const res = await api.post("/inquiries", { ...form, type });
      setDone(res.data.message);
      setForm({ name: "", phone: "", email: "", company_name: "", order_number: "", subject: "", message: "" });
    } catch (err: any) {
      setError(err?.response?.data?.message || "Please verify your BD phone number and message.");
    } finally {
      setLoading(false);
    }
  };

  return (
    <form onSubmit={handleSubmit} className="bg-[#F8F9FA] border border-gray-200 rounded-2xl p-6 space-y-4">
      <h2 className="text-lg font-extrabold text-[#111111]">
        {type === "complaint"
          ? "Submit Complaint / Advice"
          : type === "corporate"
          ? "Request Corporate Quote"
          : "Send Us a Message"}
      </h2>
      <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <input
          required
          placeholder="Your Name *"
          value={form.name}
          onChange={(e) => setForm({ ...form, name: e.target.value })}
          className="bg-white border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm"
        />
        <input
          required
          placeholder="Mobile Number (01XXXXXXXXX) *"
          value={form.phone}
          onChange={(e) => setForm({ ...form, phone: e.target.value })}
          className="bg-white border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm"
        />
        <input
          type="email"
          placeholder="Email (optional)"
          value={form.email}
          onChange={(e) => setForm({ ...form, email: e.target.value })}
          className="bg-white border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm"
        />
        {type === "corporate" ? (
          <input
            placeholder="Company / Organization Name"
            value={form.company_name}
            onChange={(e) => setForm({ ...form, company_name: e.target.value })}
            className="bg-white border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm"
          />
        ) : (
          <input
            placeholder="Order Number (optional)"
            value={form.order_number}
            onChange={(e) => setForm({ ...form, order_number: e.target.value })}
            className="bg-white border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm"
          />
        )}
      </div>
      <input
        placeholder="Subject"
        value={form.subject}
        onChange={(e) => setForm({ ...form, subject: e.target.value })}
        className="w-full bg-white border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm"
      />
      <textarea
        required
        rows={4}
        placeholder="Write your message (minimum 10 characters) *"
        value={form.message}
        onChange={(e) => setForm({ ...form, message: e.target.value })}
        className="w-full bg-white border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm"
      />
      {error && <p className="text-xs text-rose-600 font-semibold">{error}</p>}
      {done && (
        <p className="text-xs text-[#16A34A] font-semibold flex items-center gap-1.5">
          <CheckCircle2 className="w-4 h-4" />
          {done}
        </p>
      )}
      <button
        type="submit"
        disabled={loading}
        className="bg-[#F97316] hover:bg-[#EA580C] text-white font-bold px-6 py-3 rounded-xl text-sm inline-flex items-center gap-2 transition"
      >
        {loading && <Loader2 className="w-4 h-4 animate-spin" />}
        Submit Inquiry
      </button>
    </form>
  );
}
