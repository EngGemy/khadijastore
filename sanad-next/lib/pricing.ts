import { offers, matchaTier, freeDelivery, type Offer } from "@/data/offers";
import { products, type Product } from "@/data/products";
import { formatGrams } from "./format";

export const getOffer = (slug: string) => offers.find((o) => o.slug === slug);
export const getProduct = (slug: string) => products.find((p) => p.slug === slug);

export const featuredOffers = () =>
  offers.filter((o) => o.featured).sort((a, b) => a.order - b.order);

export const sortedOffers = () => [...offers].sort((a, b) => a.order - b.order);

const isPast = (iso: string | undefined, now: Date) => !!iso && now.getTime() > new Date(iso).getTime();

export const isDeliveryFree = (now = new Date()) =>
  freeDelivery.active && !isPast(freeDelivery.until, now);

export type OfferView = {
  price: number;
  /** only set when a real compare-at price exists and is higher than price */
  compareAt?: number;
  savings?: number;
  /** ISO date to display as «العرض لحد …». Undefined if no deadline or deadline passed. */
  endsAt?: string;
  expired: boolean;
  /** matcha 2-bag tier (only while active) */
  tier?: { qty: number; price: number };
};

/** Resolves the live price of an offer: switches to priceAfterDeadline after endsAt. */
export function getOfferView(offer: Offer, now = new Date()): OfferView {
  const expired = isPast(offer.endsAt, now);
  const price = expired && offer.priceAfterDeadline ? offer.priceAfterDeadline : offer.price;
  const compareAt = offer.compareAt && offer.compareAt > price ? offer.compareAt : undefined;
  const tierActive = offer.slug === "matcha" && !isPast(matchaTier.endsAt, now);
  return {
    price,
    compareAt,
    savings: compareAt ? compareAt - price : undefined,
    endsAt: offer.endsAt && !expired ? offer.endsAt : offer.slug === "matcha" && tierActive ? matchaTier.endsAt : undefined,
    expired,
    tier: tierActive ? { qty: matchaTier.qty, price: matchaTier.price } : undefined,
  };
}

/** Total for N units of an offer (applies the matcha 2-bag tier). */
export function offerLineTotal(offer: Offer, qty: number, now = new Date()): number {
  const v = getOfferView(offer, now);
  if (v.tier) {
    const bundles = Math.floor(qty / v.tier.qty);
    return bundles * v.tier.price + (qty % v.tier.qty) * v.price;
  }
  return v.price * qty;
}

export const retailPer100g = (p: Product): number | undefined =>
  p.requestPrice ? undefined : (p.retailPer100g ?? (p.pricePerKg ? p.pricePerKg / 10 : undefined));

export const productPriceFor = (p: Product, grams: number): number | undefined => {
  const per100 = retailPer100g(p);
  return per100 === undefined ? undefined : Math.round(per100 * (grams / 100));
};

export const WEIGHT_OPTIONS = [100, 250, 500, 1000] as const;

/* ---------- Cart lines ---------- */
export type CartLine =
  | { kind: "offer"; slug: string; qty: number }
  | { kind: "product"; slug: string; grams: number; qty: number };

export const lineKey = (l: CartLine) => (l.kind === "offer" ? `o:${l.slug}` : `p:${l.slug}:${l.grams}`);

export type ResolvedLine = {
  key: string;
  line: CartLine;
  title: string;
  detail: string;
  image: string;
  qty: number;
  total: number;
};

export function resolveLine(line: CartLine, now = new Date()): ResolvedLine | null {
  if (line.kind === "offer") {
    const offer = getOffer(line.slug);
    if (!offer) return null;
    return {
      key: lineKey(line), line, title: offer.title,
      detail: offer.items.map((i) => `${formatGrams(i.grams)} ${i.name}`).join(" + "),
      image: offer.image, qty: line.qty, total: offerLineTotal(offer, line.qty, now),
    };
  }
  const product = getProduct(line.slug);
  if (!product) return null;
  const unit = productPriceFor(product, line.grams);
  if (unit === undefined) return null;
  return {
    key: lineKey(line), line, title: product.name, detail: formatGrams(line.grams),
    image: product.image, qty: line.qty, total: unit * line.qty,
  };
}

export function summarize(lines: CartLine[], now = new Date()) {
  const resolved = lines.map((l) => resolveLine(l, now)).filter((x): x is ResolvedLine => !!x);
  const subtotal = resolved.reduce((s, r) => s + r.total, 0);
  const delivery = 0; // TODO(owner): paid-delivery fee after free-delivery period ends
  return { resolved, subtotal, delivery, deliveryFree: isDeliveryFree(now), total: subtotal + delivery };
}
