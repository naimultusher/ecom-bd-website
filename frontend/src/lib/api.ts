import axios from "axios";

export const API_URL =
  process.env.NEXT_PUBLIC_API_URL || "http://127.0.0.1:8000/api";

export const api = axios.create({
  baseURL: API_URL,
  headers: {
    Accept: "application/json",
    "Content-Type": "application/json",
  },
});

export async function serverFetch<T>(
  path: string,
  revalidate = 60
): Promise<T | null> {
  try {
    const res = await fetch(`${API_URL}${path}`, {
      ...(revalidate === 0 ? { cache: "no-store" } : { next: { revalidate } }),
      headers: { Accept: "application/json" },
    });
    if (!res.ok) return null;
    return (await res.json()) as T;
  } catch {
    return null;
  }
}
