"use client";

import { useEffect, useRef, useState } from "react";
import { X } from "lucide-react";
import CheckoutForm from "./CheckoutForm";
import { lineKey, type CartLine } from "@/lib/pricing";

/** Bottom sheet (mobile) / centered dialog (desktop) for "اطلب دلوقتي". */
export default function OrderSheet({ initialLines, onClose }: { initialLines: CartLine[]; onClose: () => void }) {
  const [lines, setLines] = useState(initialLines);
  const panelRef = useRef<HTMLDivElement>(null);

  useEffect(() => {
    const prevOverflow = document.body.style.overflow;
    document.body.style.overflow = "hidden";
    const prevFocus = document.activeElement as HTMLElement | null;
    panelRef.current?.focus();
    const onKey = (e: KeyboardEvent) => {
      if (e.key === "Escape") onClose();
    };
    document.addEventListener("keydown", onKey);
    return () => {
      document.body.style.overflow = prevOverflow;
      document.removeEventListener("keydown", onKey);
      prevFocus?.focus?.();
    };
  }, [onClose]);

  return (
    <div className="fixed inset-0 z-[70] flex items-end justify-center sm:items-center" role="presentation">
      <div className="absolute inset-0 bg-black/55" onClick={onClose} aria-hidden />
      <div
        ref={panelRef}
        tabIndex={-1}
        role="dialog"
        aria-modal="true"
        aria-label="إتمام الطلب"
        className="relative max-h-[92dvh] w-full overflow-y-auto rounded-t-3xl bg-sanad-cream p-5 shadow-soft outline-none sm:max-w-lg sm:rounded-3xl"
      >
        <div className="mb-4 flex items-center justify-between">
          <h2 className="font-cairo text-xl font-extrabold text-sanad-green">اطلب دلوقتي</h2>
          <button type="button" onClick={onClose} aria-label="إغلاق" className="grid h-10 w-10 place-items-center rounded-full bg-white shadow-card">
            <X className="h-5 w-5" />
          </button>
        </div>
        <CheckoutForm
          lines={lines}
          onQtyChange={(key, qty) =>
            setLines((ls) => ls.map((l) => (lineKey(l) === key ? { ...l, qty: Math.max(1, Math.min(50, qty)) } : l)))
          }
        />
      </div>
    </div>
  );
}
