"use client";

import { useEffect, useState } from "react";
import { CheckCircle2, Loader2, ShieldCheck } from "lucide-react";
import { api } from "@/lib/api";
import { isValidBdPhone, normalizeBdPhone } from "@/lib/format";

interface Props {
  phone: string;
  purpose: "checkout" | "register";
  verifiedToken: string | null;
  onVerified: (token: string | null) => void;
}

export function PhoneOtpVerifier({
  phone,
  purpose,
  verifiedToken,
  onVerified,
}: Props) {
  const [otpSent, setOtpSent] = useState(false);
  const [code, setCode] = useState("");
  const [sending, setSending] = useState(false);
  const [verifying, setVerifying] = useState(false);
  const [cooldown, setCooldown] = useState(0);
  const [message, setMessage] = useState<string | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [devOtp, setDevOtp] = useState<string | null>(null);
  const [lastSentPhone, setLastSentPhone] = useState<string>("");

  const normalized = normalizeBdPhone(phone);

  // Reset verification if customer edits their phone number
  useEffect(() => {
    if (verifiedToken && lastSentPhone && normalized !== lastSentPhone) {
      onVerified(null);
      setOtpSent(false);
      setCode("");
      setMessage(null);
      setDevOtp(null);
    }
  }, [normalized, verifiedToken, lastSentPhone, onVerified]);

  useEffect(() => {
    if (cooldown <= 0) return;
    const t = setInterval(() => setCooldown((c) => Math.max(0, c - 1)), 1000);
    return () => clearInterval(t);
  }, [cooldown]);

  const sendOtp = async () => {
    setError(null);
    setMessage(null);
    setDevOtp(null);

    if (!isValidBdPhone(phone)) {
      setError("Enter a valid 11-digit BD mobile number (01XXXXXXXXX) first.");
      return;
    }

    setSending(true);
    try {
      const res = await api.post("/otp/send", {
        phone: normalized,
        purpose,
      });
      setOtpSent(true);
      setLastSentPhone(normalized);
      setCooldown(Number(res.data.resend_seconds ?? 60));
      setMessage(res.data.message);
      if (res.data.dev_otp) {
        setDevOtp(String(res.data.dev_otp));
      }
    } catch (err: any) {
      setError(
        err?.response?.data?.errors?.phone?.[0] ||
          err?.response?.data?.message ||
          "Could not send OTP right now."
      );
    } finally {
      setSending(false);
    }
  };

  const verifyOtp = async () => {
    setError(null);
    if (!/^\d{4}$/.test(code.trim())) {
      setError("Please enter the 4-digit OTP code.");
      return;
    }

    setVerifying(true);
    try {
      const res = await api.post("/otp/verify", {
        phone: normalized,
        purpose,
        code: code.trim(),
      });
      onVerified(res.data.verification_token);
      setMessage(res.data.message);
      setDevOtp(null);
    } catch (err: any) {
      setError(
        err?.response?.data?.errors?.code?.[0] ||
          err?.response?.data?.message ||
          "Invalid 4-digit OTP code."
      );
    } finally {
      setVerifying(false);
    }
  };

  if (verifiedToken) {
    return (
      <div className="rounded-xl bg-[#DCFCE7] border border-green-200 px-3.5 py-2.5 flex items-center gap-2 text-xs font-bold text-[#16A34A]">
        <CheckCircle2 className="w-4 h-4 shrink-0" />
        <span>Phone number verified ({normalized})</span>
      </div>
    );
  }

  return (
    <div className="rounded-xl bg-[#FFF7ED] border border-orange-200 p-3.5 space-y-2.5">
      <div className="flex flex-wrap items-center justify-between gap-2">
        <span className="text-xs font-bold text-[#111111] flex items-center gap-1.5">
          <ShieldCheck className="w-4 h-4 text-[#F97316]" />
          4-Digit Phone OTP Verification
        </span>
        <button
          type="button"
          onClick={sendOtp}
          disabled={sending || cooldown > 0}
          className="bg-[#111111] hover:bg-[#F97316] disabled:bg-gray-300 text-white text-xs font-bold px-3.5 py-1.5 rounded-lg inline-flex items-center gap-1.5 transition"
        >
          {sending && <Loader2 className="w-3.5 h-3.5 animate-spin" />}
          {cooldown > 0 ? `Resend in ${cooldown}s` : otpSent ? "Resend OTP" : "Send 4-Digit OTP"}
        </button>
      </div>

      {otpSent && (
        <div className="flex items-center gap-2">
          <input
            type="text"
            inputMode="numeric"
            maxLength={4}
            value={code}
            onChange={(e) => setCode(e.target.value.replace(/\D+/g, "").slice(0, 4))}
            placeholder="0000"
            className="w-28 bg-white border border-gray-300 rounded-lg px-3 py-2 text-center font-mono text-base font-extrabold tracking-[0.35em] focus:outline-none focus:border-[#F97316]"
          />
          <button
            type="button"
            onClick={verifyOtp}
            disabled={verifying || code.length !== 4}
            className="bg-[#F97316] hover:bg-[#EA580C] disabled:bg-gray-300 text-white text-xs font-bold px-4 py-2.5 rounded-lg inline-flex items-center gap-1.5 transition"
          >
            {verifying && <Loader2 className="w-3.5 h-3.5 animate-spin" />}
            Verify OTP
          </button>
        </div>
      )}

      {message && <p className="text-[11px] text-gray-700 font-medium">{message}</p>}
      {devOtp && (
        <p className="text-[11px] font-bold text-purple-700 bg-purple-50 border border-purple-200 rounded-lg px-2.5 py-1.5">
          Local Test OTP: <span className="font-mono text-sm tracking-widest">{devOtp}</span> (enable a BD SMS gateway in Admin Integration Hub for live SMS)
        </p>
      )}
      {error && <p className="text-[11px] text-rose-600 font-semibold">{error}</p>}
    </div>
  );
}
