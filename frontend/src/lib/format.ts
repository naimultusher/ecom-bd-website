export function formatBDT(amount: number | string | null | undefined): string {
  const num = Number(amount ?? 0);
  if (Number.isNaN(num)) return "৳0";
  return `৳${Math.round(num).toLocaleString("en-IN")}`;
}

export function normalizeBdPhone(phone: string): string {
  const bangla = ["০", "১", "২", "৩", "৪", "৫", "৬", "৭", "৮", "৯"];
  let cleaned = phone.trim();
  bangla.forEach((d, idx) => {
    cleaned = cleaned.replaceAll(d, String(idx));
  });
  let digits = cleaned.replace(/\D+/g, "");
  if (digits.startsWith("8801") && digits.length === 13) {
    digits = digits.slice(2);
  } else if (digits.startsWith("008801") && digits.length === 15) {
    digits = digits.slice(4);
  } else if (digits.startsWith("1") && digits.length === 10) {
    digits = "0" + digits;
  }
  return digits;
}

export function isValidBdPhone(phone: string): boolean {
  return /^01[3-9]\d{8}$/.test(normalizeBdPhone(phone));
}

export function cn(...classes: (string | undefined | null | false)[]): string {
  return classes.filter(Boolean).join(" ");
}

export function getSessionId(): string {
  if (typeof window === "undefined") return "ssr";
  let id = localStorage.getItem("th_session_id");
  if (!id) {
    id = `sess_${Date.now()}_${Math.random().toString(36).slice(2, 10)}`;
    localStorage.setItem("th_session_id", id);
  }
  return id;
}
