"use client";

import { useState } from "react";
import Link from "next/link";
import { Bot, Loader2, Send, Sparkles, X } from "lucide-react";
import { api } from "@/lib/api";
import { formatBDT } from "@/lib/format";
import type { StoreConfig } from "@/types";

interface ChatProduct {
  id: number;
  name: string;
  slug: string;
  price: number;
  thumbnail: string | null;
  category?: string | null;
}

interface Message {
  role: "user" | "assistant";
  content: string;
  products?: ChatProduct[];
}

export function FloatingAiChatbot({ config }: { config: StoreConfig }) {
  const [open, setOpen] = useState(false);
  const [input, setInput] = useState("");
  const [loading, setLoading] = useState(false);
  const [messages, setMessages] = useState<Message[]>([
    {
      role: "assistant",
      content:
        config.chatbot?.config?.welcome_message ||
        "Assalamu Alaikum! Ask me in Bangla, Banglish, or English to find the best in-stock gadget for your budget.",
    },
  ]);

  if (!config.chatbot?.enabled) return null;

  const sendMessage = async (e: React.FormEvent) => {
    e.preventDefault();
    const text = input.trim();
    if (!text || loading) return;

    const nextMessages: Message[] = [...messages, { role: "user", content: text }];
    setMessages(nextMessages);
    setInput("");
    setLoading(true);

    try {
      const res = await api.post("/chatbot", {
        message: text,
        history: nextMessages.slice(-6).map((m) => ({ role: m.role, content: m.content })),
      });
      setMessages([
        ...nextMessages,
        {
          role: "assistant",
          content: res.data.reply,
          products: res.data.products ?? [],
        },
      ]);
    } catch {
      setMessages([
        ...nextMessages,
        {
          role: "assistant",
          content: "Sorry, I had trouble connecting. Please try again or reach us on WhatsApp!",
        },
      ]);
    } finally {
      setLoading(false);
    }
  };

  return (
    <div className="fixed bottom-20 md:bottom-6 right-4 md:right-6 z-40">
      {open && (
        <div className="mb-3 w-[340px] max-w-[calc(100vw-2rem)] h-[460px] bg-white rounded-2xl shadow-2xl border border-gray-200 flex flex-col overflow-hidden">
          <div className="bg-[#0B0B0B] text-white px-4 py-3 flex items-center justify-between">
            <div className="flex items-center gap-2">
              <div className="w-8 h-8 rounded-full bg-brand-gradient flex items-center justify-center">
                <Sparkles className="w-4 h-4 text-white" />
              </div>
              <div>
                <p className="text-sm font-bold leading-tight">
                  {config.chatbot?.config?.bot_name || "TechHaat AI"}
                </p>
                <p className="text-[10px] text-green-400">Online • Bangla / Banglish / EN</p>
              </div>
            </div>
            <button onClick={() => setOpen(false)} className="p-1 hover:bg-white/10 rounded-full">
              <X className="w-4 h-4" />
            </button>
          </div>

          <div className="flex-1 overflow-y-auto p-3 space-y-3 bg-[#F8F9FA]">
            {messages.map((m, idx) => (
              <div key={idx} className={`flex flex-col ${m.role === "user" ? "items-end" : "items-start"}`}>
                <div
                  className={`max-w-[85%] rounded-2xl px-3.5 py-2 text-xs leading-relaxed ${
                    m.role === "user"
                      ? "bg-[#F97316] text-white rounded-br-sm"
                      : "bg-white border border-gray-200 text-gray-800 rounded-bl-sm"
                  }`}
                >
                  {m.content}
                </div>
                {m.products && m.products.length > 0 && (
                  <div className="mt-2 w-full space-y-1.5">
                    {m.products.map((p) => (
                      <Link
                        key={p.id}
                        href={`/product/${p.slug}`}
                        onClick={() => setOpen(false)}
                        className="flex items-center gap-2.5 p-2 rounded-xl bg-white border border-gray-200 hover:border-[#F97316] transition"
                      >
                        <img
                          src={p.thumbnail || "https://placehold.co/60x60?text=Item"}
                          alt={p.name}
                          className="w-10 h-10 rounded-lg object-cover bg-gray-50"
                        />
                        <div className="flex-1 min-w-0">
                          <p className="text-[11px] font-bold text-gray-900 truncate">{p.name}</p>
                          <p className="text-[11px] font-bold text-[#F97316]">{formatBDT(p.price)}</p>
                        </div>
                      </Link>
                    ))}
                  </div>
                )}
              </div>
            ))}
            {loading && (
              <div className="flex items-center gap-2 text-xs text-gray-500">
                <Loader2 className="w-3.5 h-3.5 animate-spin text-[#F97316]" />
                Searching in-stock products...
              </div>
            )}
          </div>

          <form onSubmit={sendMessage} className="p-2.5 bg-white border-t border-gray-200 flex items-center gap-2">
            <input
              type="text"
              value={input}
              onChange={(e) => setInput(e.target.value)}
              placeholder="e.g., earbuds under 10000 tk"
              className="flex-1 text-xs px-3 py-2 rounded-full bg-gray-100 focus:outline-none focus:ring-2 focus:ring-[#F97316]"
            />
            <button
              type="submit"
              disabled={loading}
              className="w-8 h-8 rounded-full bg-[#F97316] hover:bg-[#EA580C] text-white flex items-center justify-center shrink-0"
            >
              <Send className="w-3.5 h-3.5" />
            </button>
          </form>
        </div>
      )}

      <button
        type="button"
        onClick={() => setOpen(!open)}
        className="w-13 h-13 rounded-full bg-brand-gradient shadow-xl hover:scale-105 transition flex items-center justify-center text-white"
        aria-label="Open AI Shopping Assistant"
      >
        {open ? <X className="w-6 h-6" /> : <Bot className="w-6 h-6" />}
      </button>
    </div>
  );
}
