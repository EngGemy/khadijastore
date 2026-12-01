"use client";

import { useOrderSheet } from "./Providers";
import type { CartLine } from "@/lib/pricing";

export default function OrderButton({
  lines, children = "اطلب دلوقتي", className = "btn btn-primary",
}: { lines: CartLine[]; children?: React.ReactNode; className?: string }) {
  const sheet = useOrderSheet();
  return (
    <button type="button" className={className} onClick={() => sheet.open(lines)}>
      {children}
    </button>
  );
}
