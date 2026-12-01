import { z } from "zod";
import { EGYPT_PHONE_REGEX, governorates } from "@/data/site";

const phone = z.string().trim().regex(EGYPT_PHONE_REGEX, "اكتب رقم موبايل مصري صح (١١ رقم)");
const governorate = z.enum(governorates, { message: "اختار المحافظة" });

export const lineSchema = z.discriminatedUnion("kind", [
  z.object({ kind: z.literal("offer"), slug: z.string().min(1), qty: z.number().int().min(1).max(50) }),
  z.object({
    kind: z.literal("product"), slug: z.string().min(1),
    grams: z.number().int().min(50).max(50000), qty: z.number().int().min(1).max(50),
  }),
]);

export const retailOrderSchema = z.object({
  type: z.literal("retail"),
  name: z.string().trim().min(2, "اكتب اسمك"),
  phone,
  governorate,
  address: z.string().trim().min(8, "اكتب العنوان بالتفصيل"),
  notes: z.string().trim().max(500).optional(),
  lines: z.array(lineSchema).min(1, "السلة فاضية").max(30),
});

export const wholesaleOrderSchema = z.object({
  type: z.literal("wholesale"),
  name: z.string().trim().min(2, "اكتب اسمك"),
  shop: z.string().trim().max(100).optional(),
  phone,
  governorate,
  notes: z.string().trim().max(500).optional(),
  rows: z
    .array(z.object({ slug: z.string().min(1), kilos: z.number().min(1).max(5000) }))
    .min(1, "اختار منتج واحد على الأقل")
    .max(20),
});

export const contactSchema = z.object({
  type: z.literal("contact"),
  name: z.string().trim().min(2, "اكتب اسمك"),
  phone,
  message: z.string().trim().min(3, "اكتب رسالتك").max(1000),
});

export const orderSchema = z.discriminatedUnion("type", [
  retailOrderSchema,
  wholesaleOrderSchema,
  contactSchema,
]);

export type RetailOrderInput = z.infer<typeof retailOrderSchema>;
export type WholesaleOrderInput = z.infer<typeof wholesaleOrderSchema>;
export type ContactInput = z.infer<typeof contactSchema>;
export type OrderInput = z.infer<typeof orderSchema>;

export type OrderResponse =
  | { ok: true; orderNumber: string; whatsappUrl: string; total?: number; saved: boolean }
  | { ok: false; error: string; fieldErrors?: Record<string, string> };
