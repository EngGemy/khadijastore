import { site } from "@/data/site";
import type { Offer } from "@/data/offers";
import type { Product } from "@/data/products";
import { formatGrams, formatNumber } from "./format";

export const buildWhatsAppLink = (text: string) =>
  `https://wa.me/${site.whatsappNumber}?text=${encodeURIComponent(text)}`;

export const offerItemsText = (offer: Offer) =>
  offer.items.map((i) => `${formatGrams(i.grams)} ${i.name}`).join("، ");

export const offerMessage = (offer: Offer, price: number) =>
  `أهلاً سند 🌿 عايز أطلب ${offer.title} (${offerItemsText(offer)}) بسعر ${formatNumber(price)} جنيه. الاسم: … العنوان: … الموبايل: …`;

export const productMessage = (product: Product, grams: number) =>
  `أهلاً سند 🌿 عايز ${formatGrams(grams)} ${product.name}. الاسم: … العنوان: … الموبايل: …`;

export const productPriceQuestion = (product: Product) =>
  `أهلاً سند 🌿 عايز أعرف سعر ${product.name}.`;

export const wholesaleMessage = (
  rows: { name: string; kilos: number }[],
  governorate: string,
  nameOrShop: string,
  phone: string,
) =>
  `أهلاً سند 📦 طلب جملة: ${rows.map((r) => `${r.name} – ${formatNumber(r.kilos)} كيلو`).join("، ")}. المحافظة: ${governorate}. الاسم/المحل: ${nameOrShop}. الموبايل: ${phone}`;

export const generalMessage = "أهلاً سند 🌿 عندي استفسار.";
