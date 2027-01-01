import { serverFetch } from "@/lib/api";
import { ShopArchiveClient } from "@/components/shop/ShopArchiveClient";

export const metadata = {
  title: "Shop All Products | TechHaat BD",
  description: "Browse genuine smartphones, laptops, earbuds, smartwatches, and tech accessories in Bangladesh.",
};

export default async function ShopPage({
  searchParams,
}: {
  searchParams: Promise<Record<string, string | undefined>>;
}) {
  const sp = await searchParams;
  const qs = new URLSearchParams();
  Object.entries(sp).forEach(([k, v]) => {
    if (v) qs.set(k, v);
  });

  const data = await serverFetch<any>(`/products?${qs.toString()}`, 30);

  if (!data) {
    return (
      <div className="max-w-7xl mx-auto px-4 py-16 text-center">
        <h1 className="text-2xl font-bold">Unable to load products right now.</h1>
      </div>
    );
  }

  return (
    <ShopArchiveClient
      products={data.products}
      filters={data.filters}
      query={sp}
    />
  );
}
