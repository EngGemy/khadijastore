"use client";

import { createContext, useCallback, useContext, useEffect, useMemo, useState } from "react";
import { lineKey, type CartLine } from "@/lib/pricing";
import { track } from "@/lib/pixel";
import OrderSheet from "./OrderSheet";

const STORAGE_KEY = "sanad-cart-v1";

type CartCtx = {
  lines: CartLine[];
  count: number;
  hydrated: boolean;
  add: (line: CartLine) => void;
  setQty: (key: string, qty: number) => void;
  remove: (key: string) => void;
  clear: () => void;
};

type SheetCtx = { open: (lines: CartLine[]) => void; close: () => void };

const CartContext = createContext<CartCtx | null>(null);
const SheetContext = createContext<SheetCtx | null>(null);

export const useCart = () => {
  const ctx = useContext(CartContext);
  if (!ctx) throw new Error("useCart must be used inside <Providers>");
  return ctx;
};
export const useOrderSheet = () => {
  const ctx = useContext(SheetContext);
  if (!ctx) throw new Error("useOrderSheet must be used inside <Providers>");
  return ctx;
};

function readStorage(): CartLine[] {
  try {
    const raw = localStorage.getItem(STORAGE_KEY);
    if (!raw) return [];
    const parsed = JSON.parse(raw);
    return Array.isArray(parsed) ? (parsed as CartLine[]) : [];
  } catch {
    return [];
  }
}

export default function Providers({ children }: { children: React.ReactNode }) {
  const [lines, setLines] = useState<CartLine[]>([]);
  const [hydrated, setHydrated] = useState(false);
  const [sheetLines, setSheetLines] = useState<CartLine[] | null>(null);

  useEffect(() => {
    setLines(readStorage());
    setHydrated(true);
  }, []);

  useEffect(() => {
    if (!hydrated) return;
    try {
      localStorage.setItem(STORAGE_KEY, JSON.stringify(lines));
    } catch {
      /* storage unavailable (private mode) — cart lives in memory only */
    }
  }, [lines, hydrated]);

  const add = useCallback((line: CartLine) => {
    setLines((prev) => {
      const key = lineKey(line);
      const exists = prev.find((l) => lineKey(l) === key);
      if (exists) return prev.map((l) => (lineKey(l) === key ? { ...l, qty: Math.min(50, l.qty + line.qty) } : l));
      return [...prev, line];
    });
    track("AddToCart", { content_ids: [line.slug], content_type: "product", currency: "EGP" });
  }, []);

  const setQty = useCallback((key: string, qty: number) => {
    setLines((prev) =>
      prev.map((l) => (lineKey(l) === key ? { ...l, qty: Math.max(1, Math.min(50, qty)) } : l)),
    );
  }, []);

  const remove = useCallback((key: string) => setLines((prev) => prev.filter((l) => lineKey(l) !== key)), []);
  const clear = useCallback(() => setLines([]), []);

  const cart = useMemo<CartCtx>(
    () => ({ lines, count: lines.reduce((s, l) => s + l.qty, 0), hydrated, add, setQty, remove, clear }),
    [lines, hydrated, add, setQty, remove, clear],
  );
  const sheet = useMemo<SheetCtx>(
    () => ({ open: (l) => setSheetLines(l), close: () => setSheetLines(null) }),
    [],
  );

  return (
    <CartContext.Provider value={cart}>
      <SheetContext.Provider value={sheet}>
        {children}
        {sheetLines && <OrderSheet initialLines={sheetLines} onClose={sheet.close} />}
      </SheetContext.Provider>
    </CartContext.Provider>
  );
}
