import { NextResponse } from "next/server";
import { orderSchema, type OrderResponse } from "@/lib/order-schema";
import { summarize, getProduct, type CartLine } from "@/lib/pricing";
import { buildWhatsAppLink, wholesaleMessage } from "@/lib/whatsapp";
import { formatNumber } from "@/lib/format";

export const runtime = "nodejs";
export const dynamic = "force-dynamic";

function orderNumber() {
  const parts = new Intl.DateTimeFormat("en-GB", {
    timeZone: "Africa/Cairo", year: "2-digit", month: "2-digit", day: "2-digit",
  }).formatToParts(new Date());
  const get = (t: string) => parts.find((p) => p.type === t)?.value ?? "00";
  const alphabet = "ABCDEFGHJKLMNPQRSTUVWXYZ23456789";
  let rand = "";
  for (let i = 0; i < 4; i++) rand += alphabet[Math.floor(Math.random() * alphabet.length)];
  return `SND-${get("year")}${get("month")}${get("day")}-${rand}`;
}

async function sendToWebhook(payload: unknown): Promise<boolean> {
  const url = process.env.ORDER_WEBHOOK_URL;
  if (!url) {
    console.log("[order] ORDER_WEBHOOK_URL not set — order only logged:", JSON.stringify(payload));
    return false;
  }
  try {
    const res = await fetch(url, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(payload),
      signal: AbortSignal.timeout(8000),
    });
    return res.ok;
  } catch (e) {
    console.error("[order] webhook failed", e);
    return false;
  }
}

const fail = (error: string, status = 400, fieldErrors?: Record<string, string>) =>
  NextResponse.json<OrderResponse>({ ok: false, error, fieldErrors }, { status });

export async function POST(req: Request) {
  let body: unknown;
  try {
    body = await req.json();
  } catch {
    return fail("طلب غير صالح");
  }

  const parsed = orderSchema.safeParse(body);
  if (!parsed.success) {
    const fieldErrors: Record<string, string> = {};
    for (const issue of parsed.error.issues) {
      const key = String(issue.path[0] ?? "form");
      if (!fieldErrors[key]) fieldErrors[key] = issue.message;
    }
    return fail("راجع البيانات اللي كتبتها", 400, fieldErrors);
  }

  const data = parsed.data;
  const number = orderNumber();
  const createdAt = new Date().toISOString();

  if (data.type === "retail") {
    const lines = data.lines as CartLine[];
    const { resolved, subtotal, delivery, total } = summarize(lines);
    if (resolved.length !== lines.length) return fail("في منتج في السلة مش متاح دلوقتي");

    const items = resolved.map((r) => ({ title: r.title, detail: r.detail, qty: r.qty, total: r.total }));
    const saved = await sendToWebhook({
      orderNumber: number, type: "retail", createdAt,
      name: data.name, phone: data.phone, governorate: data.governorate,
      address: data.address, notes: data.notes ?? "",
      items, subtotal, delivery, total, payment: "COD",
    });

    const text =
      `أهلاً سند 🌿 أنا حجزت طلب رقم ${number}\n` +
      resolved.map((r) => `• ${r.title} (${r.detail}) × ${formatNumber(r.qty)} = ${formatNumber(r.total)} جنيه`).join("\n") +
      `\nالإجمالي: ${formatNumber(total)} جنيه (الدفع عند الاستلام)` +
      `\nالاسم: ${data.name}\nالموبايل: ${data.phone}\nالمحافظة: ${data.governorate}\nالعنوان: ${data.address}`;

    return NextResponse.json<OrderResponse>({ ok: true, orderNumber: number, whatsappUrl: buildWhatsAppLink(text), total, saved });
  }

  if (data.type === "wholesale") {
    const rows = data.rows
      .map((r) => {
        const p = getProduct(r.slug);
        return p ? { name: p.name, kilos: r.kilos, pricePerKg: p.pricePerKg ?? null } : null;
      })
      .filter((x): x is NonNullable<typeof x> => !!x);
    if (!rows.length) return fail("اختار منتج واحد على الأقل");

    const saved = await sendToWebhook({
      orderNumber: number, type: "wholesale", createdAt,
      name: data.name, shop: data.shop ?? "", phone: data.phone,
      governorate: data.governorate, notes: data.notes ?? "", rows,
    });
    const text = wholesaleMessage(rows, data.governorate, data.shop ? `${data.name} / ${data.shop}` : data.name, data.phone);
    return NextResponse.json<OrderResponse>({ ok: true, orderNumber: number, whatsappUrl: buildWhatsAppLink(text), saved });
  }

  // contact
  const saved = await sendToWebhook({
    orderNumber: number, type: "contact", createdAt,
    name: data.name, phone: data.phone, message: data.message,
  });
  const text = `أهلاً سند 🌿 ${data.message}\nالاسم: ${data.name}\nالموبايل: ${data.phone}`;
  return NextResponse.json<OrderResponse>({ ok: true, orderNumber: number, whatsappUrl: buildWhatsAppLink(text), saved });
}
