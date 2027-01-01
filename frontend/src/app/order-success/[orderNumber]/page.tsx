import Link from "next/link";
import { CheckCircle2, PackageSearch } from "lucide-react";

export default async function OrderSuccessPage({
  params,
  searchParams,
}: {
  params: Promise<{ orderNumber: string }>;
  searchParams: Promise<{ payment?: string }>;
}) {
  const { orderNumber } = await params;
  const { payment } = await searchParams;

  return (
    <div className="max-w-xl mx-auto px-4 py-16 text-center">
      <div className="bg-white rounded-3xl border border-gray-200 p-8 md:p-10 space-y-5 shadow-sm">
        <div className="w-16 h-16 rounded-full bg-[#DCFCE7] text-[#16A34A] flex items-center justify-center mx-auto">
          <CheckCircle2 className="w-9 h-9" />
        </div>
        <h1 className="text-2xl md:text-3xl font-extrabold text-[#111111]">
          Order Placed Successfully!
        </h1>
        <p className="text-sm text-gray-600">
          Thank you for shopping with TechHaat BD. Your order reference number is:
        </p>
        <div className="bg-[#FFF7ED] border border-orange-200 rounded-2xl py-3 px-6 inline-block">
          <span className="text-xl font-extrabold text-[#F97316] tracking-wider">
            #{orderNumber}
          </span>
        </div>
        {payment === "failed" && (
          <p className="text-xs text-rose-600 font-semibold">
            Online payment was not completed. Our team will reach out to help you complete it.
          </p>
        )}
        <p className="text-xs text-gray-500">
          You will receive an SMS confirmation and optional automated call shortly.
        </p>
        <div className="flex flex-col sm:flex-row gap-3 justify-center pt-2">
          <Link
            href="/order-tracking"
            className="bg-[#111111] hover:bg-[#F97316] text-white font-bold px-6 py-3 rounded-xl text-sm inline-flex items-center justify-center gap-2 transition"
          >
            <PackageSearch className="w-4 h-4" />
            Track Order
          </Link>
          <Link
            href="/shop"
            className="border border-gray-300 hover:border-[#F97316] font-bold px-6 py-3 rounded-xl text-sm transition"
          >
            Continue Shopping
          </Link>
        </div>
      </div>
    </div>
  );
}
