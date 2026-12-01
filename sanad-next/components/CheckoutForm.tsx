"use client";

import { useEffect, useMemo, useState } from "react";
import Image from "next/image";
import { Minus, Plus, Trash2, CheckCircle2, MessageCircle } from "lucide-react";
import { governorates } from "@/data/site";
import { lineKey, summarize, type CartLine } from "@/lib/pricing";
import { formatNumber } from "@/lib/format";
import { track } from "@/lib/pixel";
import type { OrderResponse } from "@/lib/order-schema";

type Props = {
  lines: CartLine[];
  onQtyChange?: (key: string, qty: number) => void;
  onRemove?: (key: string) => void;
  onSuccess?: () => void;
};

type Success = Extract<OrderResponse, { ok: true }>;

export default function CheckoutForm({ lines, onQtyChange, onRemove, onSuccess }: Props) {
  const [form, setForm] = useState({ name: "", phone: "", governorate: "", address: "", notes: "" });
  const [errors, setErrors] = useState<Record<string, string>>({});
  const [formError, setFormError] = useState("");
  const [submitting, setSubmitting] = useState(false);
  const [success, setSuccess] = useState<Success | null>(null);

  const summary = useMemo(() => summarize(lines), [lines]);

  useEffect(() => {
    track("InitiateCheckout", { value: summary.total, currency: "EGP", num_items: lines.length });
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

  const set = (k: keyof typeof form) => (e: React.ChangeEvent<HTMLInputElement | HTMLSelectElement | HTMLTextAreaElement>) => {
    setForm((f) => ({ ...f, [k]: e.target.value }));
    setErrors((er) => ({ ...er, [k]: "" }));
  };

  async function submit(e: React.FormEvent) {
    e.preventDefault();
    if (submitting) return;
    setSubmitting(true);
    setFormError("");
    setErrors({});
    try {
      const res = await fetch("/api/order", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ type: "retail", ...form, notes: form.notes || undefined, lines }),
      });
      const data = (await res.json()) as OrderResponse;
      if (!data.ok) {
        setErrors(data.fieldErrors ?? {});
        setFormError(data.error);
        return;
      }
      track("Purchase", { value: data.total ?? summary.total, currency: "EGP" });
      setSuccess(data);
      onSuccess?.();
    } catch {
      setFormError("حصلت مشكلة في الاتصال. جرّب تاني أو ابعتلنا على واتساب.");
    } finally {
      setSubmitting(false);
    }
  }

  if (success) {
    return (
      <div className="py-6 text-center" role="status">
        <CheckCircle2 className="mx-auto h-16 w-16 text-sanad-leaf" aria-hidden />
        <h3 className="mt-4 font-cairo text-2xl font-extrabold text-sanad-green">طلبك وصل ✅</h3>
        <p className="mt-2 text-lg">هنكلمك خلال ٢٤ ساعة لتأكيد الطلب</p>
        <p className="mt-4 text-sm text-sanad-ink/70">رقم طلبك</p>
        <p dir="ltr" className="font-cairo text-2xl font-extrabold tracking-wide text-sanad-gold-deep">
          {success.orderNumber}
        </p>
        <a
          href={success.whatsappUrl}
          target="_blank"
          rel="noopener noreferrer"
          onClick={() => track("Contact", { method: "whatsapp" })}
          className="btn btn-primary mt-6 w-full sm:w-auto"
        >
          <MessageCircle className="h-5 w-5" aria-hidden /> ابعت تفاصيل الطلب على واتساب
        </a>
      </div>
    );
  }

  const Err = ({ k }: { k: string }) =>
    errors[k] ? <p className="mt-1 text-sm font-medium text-red-700">{errors[k]}</p> : null;

  return (
    <form onSubmit={submit} noValidate className="space-y-5">
      {/* Summary */}
      <ul className="divide-y divide-sanad-green/10 rounded-2xl border border-sanad-green/15 bg-white">
        {summary.resolved.map((r) => (
          <li key={r.key} className="flex gap-3 p-3">
            <div className="relative h-16 w-16 shrink-0 overflow-hidden rounded-xl bg-sanad-cream">
              <Image src={r.image} alt="" fill sizes="64px" className="object-cover" />
            </div>
            <div className="min-w-0 flex-1">
              <p className="font-cairo font-bold leading-snug">{r.title}</p>
              <p className="line-clamp-2 text-sm text-sanad-ink/70">{r.detail}</p>
              <div className="mt-1 flex items-center justify-between gap-2">
                {onQtyChange ? (
                  <div className="flex items-center gap-1" role="group" aria-label="الكمية">
                    <button type="button" aria-label="قلّل الكمية" onClick={() => onQtyChange(r.key, r.qty - 1)}
                      className="grid h-8 w-8 place-items-center rounded-full border border-sanad-green/30"><Minus className="h-4 w-4" /></button>
                    <span className="min-w-6 text-center font-cairo font-bold" aria-live="polite">{formatNumber(r.qty)}</span>
                    <button type="button" aria-label="زوّد الكمية" onClick={() => onQtyChange(r.key, r.qty + 1)}
                      className="grid h-8 w-8 place-items-center rounded-full border border-sanad-green/30"><Plus className="h-4 w-4" /></button>
                    {onRemove && (
                      <button type="button" aria-label={`احذف ${r.title}`} onClick={() => onRemove(r.key)}
                        className="mr-1 grid h-8 w-8 place-items-center rounded-full text-red-700"><Trash2 className="h-4 w-4" /></button>
                    )}
                  </div>
                ) : (
                  <span className="text-sm">الكمية: {formatNumber(r.qty)}</span>
                )}
                <span className="font-cairo font-extrabold text-sanad-gold-deep">{formatNumber(r.total)} جنيه</span>
              </div>
            </div>
          </li>
        ))}
      </ul>

      <dl className="space-y-1 rounded-2xl bg-sanad-green/5 p-4 text-base">
        <div className="flex justify-between"><dt>الإجمالي الفرعي</dt><dd className="font-bold">{formatNumber(summary.subtotal)} جنيه</dd></div>
        <div className="flex justify-between">
          <dt>التوصيل</dt>
          <dd className="font-bold text-sanad-leaf">{summary.deliveryFree ? "مجاني" : `${formatNumber(summary.delivery)} جنيه`}</dd>
        </div>
        <div className="flex justify-between border-t border-sanad-green/15 pt-2 font-cairo text-lg font-extrabold">
          <dt>الإجمالي (الدفع عند الاستلام)</dt><dd className="text-sanad-gold-deep">{formatNumber(summary.total)} جنيه</dd>
        </div>
      </dl>

      {/* Fields */}
      <div className="grid gap-4 sm:grid-cols-2">
        <div>
          <label htmlFor="co-name" className="mb-1 block font-medium">الاسم</label>
          <input id="co-name" className="field" autoComplete="name" value={form.name} onChange={set("name")} aria-invalid={!!errors.name} />
          <Err k="name" />
        </div>
        <div>
          <label htmlFor="co-phone" className="mb-1 block font-medium">رقم الموبايل</label>
          <input id="co-phone" className="field" dir="ltr" inputMode="tel" autoComplete="tel" placeholder="01XXXXXXXXX"
            value={form.phone} onChange={set("phone")} aria-invalid={!!errors.phone} />
          <Err k="phone" />
        </div>
      </div>
      <div>
        <label htmlFor="co-gov" className="mb-1 block font-medium">المحافظة</label>
        <select id="co-gov" className="field" autoComplete="address-level1" value={form.governorate} onChange={set("governorate")} aria-invalid={!!errors.governorate}>
          <option value="">اختار المحافظة</option>
          {governorates.map((g) => <option key={g} value={g}>{g}</option>)}
        </select>
        <Err k="governorate" />
      </div>
      <div>
        <label htmlFor="co-address" className="mb-1 block font-medium">العنوان بالتفصيل</label>
        <textarea id="co-address" rows={2} className="field" autoComplete="street-address" value={form.address} onChange={set("address")} aria-invalid={!!errors.address} />
        <Err k="address" />
      </div>
      <div>
        <label htmlFor="co-notes" className="mb-1 block font-medium">ملاحظات <span className="text-sm text-sanad-ink/60">(اختياري)</span></label>
        <textarea id="co-notes" rows={2} className="field" value={form.notes} onChange={set("notes")} />
      </div>

      {formError && <p role="alert" className="rounded-xl bg-red-50 p-3 font-medium text-red-800">{formError}</p>}
      <Err k="lines" />

      <button type="submit" disabled={submitting || summary.resolved.length === 0} className="btn btn-primary w-full text-lg">
        {submitting ? "بنبعت طلبك…" : "أكّد الطلب — الدفع عند الاستلام"}
      </button>
      <p className="text-center text-sm text-sanad-ink/70">🚚 توصيل خلال ٢–٣ أيام لحد باب البيت • 💵 مفيش دفع أونلاين</p>
    </form>
  );
}

export { lineKey };
