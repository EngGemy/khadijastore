import Image from "next/image";
import Link from "next/link";
import type { Offer } from "@/data/offers";
import { getOfferView } from "@/lib/pricing";
import { formatDayMonth, formatNumber } from "@/lib/format";
import { buildWhatsAppLink, offerMessage } from "@/lib/whatsapp";
import Price from "./Price";
import OfferItems from "./OfferItems";
import OrderButton from "./OrderButton";
import WhatsAppLink from "./WhatsAppLink";

export default function OfferCard({ offer, priority = false }: { offer: Offer; priority?: boolean }) {
  const v = getOfferView(offer);
  return (
    <article className="flex flex-col overflow-hidden rounded-2xl bg-white shadow-card transition hover:shadow-soft">
      <Link href={`/offers/${offer.slug}`} className="relative block aspect-[4/3] overflow-hidden" aria-label={`تفاصيل ${offer.title}`}>
        <Image
          src={offer.image}
          alt={`${offer.title} — ${offer.items.map((i) => i.name).join("، ")}`}
          fill
          priority={priority}
          sizes="(min-width: 1024px) 360px, (min-width: 640px) 50vw, 100vw"
          className="object-cover transition duration-500 hover:scale-105"
        />
        {v.savings && (
          <span className="absolute right-3 top-3 rounded-full bg-sanad-green px-3 py-1 font-cairo text-sm font-bold text-white shadow-card">
            وفّر {formatNumber(v.savings)} جنيه
          </span>
        )}
      </Link>
      <div className="flex flex-1 flex-col gap-3 p-4">
        <h3 className="flex items-center gap-2 font-cairo text-xl font-extrabold text-sanad-green">
          <span className="h-3 w-3 rounded-full" style={{ background: offer.accent }} aria-hidden />
          <Link href={`/offers/${offer.slug}`}>{offer.title}</Link>
        </h3>
        <OfferItems offer={offer} />
        <div className="mt-auto space-y-1 pt-1">
          <Price value={v.price} compareAt={v.compareAt} size="lg" />
          {v.tier && (
            <p className="inline-block rounded-lg bg-sanad-gold/15 px-3 py-1 font-cairo text-sm font-bold">
              الكيسين بـ{formatNumber(v.tier.price)} جنيه
            </p>
          )}
          {v.endsAt && <p className="text-sm text-sanad-ink/70">العرض لحد {formatDayMonth(v.endsAt)}</p>}
        </div>
        <div className="grid grid-cols-2 gap-2">
          <OrderButton lines={[{ kind: "offer", slug: offer.slug, qty: 1 }]} className="btn btn-primary !px-3">
            اطلب دلوقتي
          </OrderButton>
          <WhatsAppLink href={buildWhatsAppLink(offerMessage(offer, v.price))} className="btn btn-whatsapp !px-3">
            واتساب
          </WhatsAppLink>
        </div>
      </div>
    </article>
  );
}
