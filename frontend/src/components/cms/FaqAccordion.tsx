"use client";

import { useState } from "react";
import { ChevronDown } from "lucide-react";

export function FaqAccordion({
  faqs,
}: {
  faqs: { question: string; answer: string }[];
}) {
  const [openIdx, setOpenIdx] = useState<number | null>(0);

  return (
    <div className="space-y-3">
      {faqs.map((faq, idx) => (
        <div
          key={idx}
          className="bg-white rounded-2xl border border-gray-200 overflow-hidden"
        >
          <button
            type="button"
            onClick={() => setOpenIdx(openIdx === idx ? null : idx)}
            className="w-full text-left px-5 py-4 text-sm font-bold text-[#111111] flex items-center justify-between gap-3"
          >
            <span>{faq.question}</span>
            <ChevronDown
              className={`w-4 h-4 shrink-0 transition ${
                openIdx === idx ? "rotate-180 text-[#F97316]" : "text-gray-400"
              }`}
            />
          </button>
          {openIdx === idx && (
            <div className="px-5 pb-4 text-sm text-gray-600 leading-relaxed border-t border-gray-100 pt-3">
              {faq.answer}
            </div>
          )}
        </div>
      ))}
    </div>
  );
}
