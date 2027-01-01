"use client";

import { useEffect, useState } from "react";
import Link from "next/link";
import { Building2, CreditCard, MapPin, Phone, X } from "lucide-react";
import { formatBDT } from "@/lib/format";

export interface EmiPlanItem {
  id: number;
  months: number;
  interest_rate: number;
}

export interface EmiBankItem {
  id: number;
  name: string;
  logo: string | null;
  min_amount: number;
  plans: EmiPlanItem[];
}

interface Props {
  open: boolean;
  onClose: () => void;
  price: number;
  productName: string;
  banks: EmiBankItem[];
  noticeBn: string;
  helpline: string;
}

export function calcEmi(price: number, interestRate: number, months: number) {
  const totalPayable = Math.round(price + (price * interestRate) / 100);
  const monthlyEmi = Math.round(totalPayable / months);
  return { monthlyEmi, totalPayable };
}

export function EmiModal({
  open,
  onClose,
  price,
  productName,
  banks,
  noticeBn,
  helpline,
}: Props) {
  const [selectedBankId, setSelectedBankId] = useState<number | null>(
    banks[0]?.id ?? null
  );

  useEffect(() => {
    if (open && !selectedBankId && banks.length > 0) {
      setSelectedBankId(banks[0].id);
    }
  }, [open, selectedBankId, banks]);

  useEffect(() => {
    if (!open) return;
    const prev = document.body.style.overflow;
    document.body.style.overflow = "hidden";
    return () => {
      document.body.style.overflow = prev;
    };
  }, [open]);

  if (!open) return null;

  const activeBank = banks.find((b) => b.id === selectedBankId) ?? banks[0];
  const belowMin = activeBank ? price < activeBank.min_amount : false;

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4">
      <div
        className="absolute inset-0 bg-black/65 backdrop-blur-xs"
        onClick={onClose}
      />

      <div className="relative w-full max-w-3xl max-h-[90vh] bg-white rounded-3xl shadow-2xl overflow-hidden flex flex-col">
        {/* Black Header with Orange Accent */}
        <div className="bg-[#0B0B0B] text-white px-5 py-4 flex items-center justify-between border-b-2 border-[#F97316] shrink-0">
          <div className="flex items-center gap-3 min-w-0">
            <div className="w-9 h-9 rounded-xl bg-[#F97316] text-white flex items-center justify-center shrink-0">
              <CreditCard className="w-5 h-5" />
            </div>
            <div className="min-w-0">
              <h2 className="text-base md:text-lg font-extrabold leading-tight">
                Available EMI Plans
              </h2>
              <p className="text-xs text-gray-300 truncate">
                {productName} • Price:{" "}
                <strong className="text-[#F97316]">{formatBDT(price)}</strong>
              </p>
            </div>
          </div>
          <button
            type="button"
            onClick={onClose}
            aria-label="Close EMI modal"
            className="p-1.5 rounded-full hover:bg-white/10 transition shrink-0"
          >
            <X className="w-5 h-5" />
          </button>
        </div>

        {/* Body: Bank Selector + Calculation Table */}
        <div className="flex-1 overflow-y-auto grid grid-cols-1 md:grid-cols-12">
          {/* Left Bank List (desktop) / Horizontal Scroll Tabs (mobile) */}
          <aside className="md:col-span-4 bg-[#F8F9FA] border-b md:border-b-0 md:border-r border-gray-200 p-3 flex md:flex-col gap-2 overflow-x-auto no-scrollbar">
            {banks.map((bank) => {
              const isSelected = activeBank?.id === bank.id;
              return (
                <button
                  key={bank.id}
                  type="button"
                  onClick={() => setSelectedBankId(bank.id)}
                  className={`flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-left border-2 transition shrink-0 md:w-full ${
                    isSelected
                      ? "border-[#F97316] bg-white shadow-sm"
                      : "border-transparent bg-white/70 hover:border-gray-200"
                  }`}
                >
                  {bank.logo ? (
                    <img
                      src={bank.logo}
                      alt={bank.name}
                      className="w-7 h-7 rounded-lg object-contain bg-white border border-gray-100 shrink-0"
                    />
                  ) : (
                    <div
                      className={`w-7 h-7 rounded-lg flex items-center justify-center shrink-0 ${
                        isSelected
                          ? "bg-[#F97316] text-white"
                          : "bg-gray-200 text-gray-600"
                      }`}
                    >
                      <Building2 className="w-4 h-4" />
                    </div>
                  )}
                  <div className="min-w-0">
                    <p
                      className={`text-xs font-bold whitespace-nowrap md:whitespace-normal leading-tight ${
                        isSelected ? "text-[#F97316]" : "text-[#111111]"
                      }`}
                    >
                      {bank.name}
                    </p>
                    <p className="text-[10px] text-gray-500 hidden md:block">
                      Min: {formatBDT(bank.min_amount)}
                    </p>
                  </div>
                </button>
              );
            })}
          </aside>

          {/* Right EMI Calculation Table */}
          <div className="md:col-span-8 p-4 md:p-5 space-y-3">
            {activeBank ? (
              <>
                <div className="flex items-center justify-between gap-2 flex-wrap">
                  <h3 className="text-sm font-extrabold text-[#111111]">
                    {activeBank.name} — Credit Card EMI
                  </h3>
                  <span className="text-[11px] font-semibold text-gray-500">
                    Min Eligible: {formatBDT(activeBank.min_amount)}
                  </span>
                </div>

                {belowMin && (
                  <div className="rounded-xl bg-amber-50 border border-amber-200 px-3.5 py-2 text-xs font-semibold text-amber-800">
                    This bank requires a minimum purchase of {formatBDT(activeBank.min_amount)} for EMI.
                  </div>
                )}

                <div className="overflow-x-auto rounded-2xl border border-gray-200">
                  <table className="w-full text-xs sm:text-sm">
                    <thead>
                      <tr className="bg-[#111111] text-white text-left">
                        <th className="px-3.5 py-2.5 font-bold">Tenure</th>
                        <th className="px-3.5 py-2.5 font-bold text-center">Interest / Charge</th>
                        <th className="px-3.5 py-2.5 font-bold text-right">Monthly EMI</th>
                        <th className="px-3.5 py-2.5 font-bold text-right">Total Payable</th>
                      </tr>
                    </thead>
                    <tbody className="divide-y divide-gray-200 bg-white">
                      {activeBank.plans.map((plan) => {
                        const { monthlyEmi, totalPayable } = calcEmi(
                          price,
                          plan.interest_rate,
                          plan.months
                        );
                        return (
                          <tr key={plan.id} className="hover:bg-[#FFF7ED]/60 transition">
                            <td className="px-3.5 py-3 font-bold text-[#111111]">
                              {plan.months} Months
                            </td>
                            <td className="px-3.5 py-3 text-center">
                              {plan.interest_rate === 0 ? (
                                <span className="bg-[#DCFCE7] text-[#16A34A] text-[11px] font-bold px-2.5 py-0.5 rounded-full">
                                  0%
                                </span>
                              ) : (
                                <span className="font-semibold text-gray-700">
                                  {plan.interest_rate}%
                                </span>
                              )}
                            </td>
                            <td className="px-3.5 py-3 text-right font-extrabold text-[#F97316]">
                              {formatBDT(monthlyEmi)}
                            </td>
                            <td className="px-3.5 py-3 text-right font-semibold text-gray-900">
                              {formatBDT(totalPayable)}
                            </td>
                          </tr>
                        );
                      })}
                    </tbody>
                  </table>
                </div>
              </>
            ) : (
              <p className="text-sm text-gray-500 py-8 text-center">
                No active EMI banks configured yet.
              </p>
            )}
          </div>
        </div>

        {/* Mandatory Bangla Notice Footer */}
        <div className="bg-[#FFF7ED] border-t border-orange-200 px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shrink-0">
          <p className="text-sm font-bold text-[#111111] leading-relaxed">
            {noticeBn || "EMI-তে পণ্য নিতে সরাসরি আমাদের শপে এসে যোগাযোগ করুন।"}
          </p>
          <div className="flex items-center gap-2 shrink-0">
            <a
              href={`tel:${helpline}`}
              className="inline-flex items-center gap-1.5 bg-[#111111] hover:bg-[#F97316] text-white text-xs font-bold px-3.5 py-2 rounded-lg transition"
            >
              <Phone className="w-3.5 h-3.5" />
              {helpline}
            </a>
            <Link
              href="/contact-us"
              onClick={onClose}
              className="inline-flex items-center gap-1.5 border border-[#F97316] text-[#F97316] hover:bg-[#F97316] hover:text-white text-xs font-bold px-3.5 py-2 rounded-lg transition"
            >
              <MapPin className="w-3.5 h-3.5" />
              Showrooms
            </Link>
          </div>
        </div>
      </div>
    </div>
  );
}
