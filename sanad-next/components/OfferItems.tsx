import type { Offer } from "@/data/offers";
import { formatGrams } from "@/lib/format";

/** Items of an offer as chips: «٢٠٠ جم جينسنج أحمر كوري ١٢ سنة». Gifts get a gold style. */
export default function OfferItems({ offer, className = "" }: { offer: Offer; className?: string }) {
  return (
    <ul className={`flex flex-wrap gap-2 ${className}`} aria-label="محتويات العرض">
      {offer.items.map((item) => (
        <li
          key={item.name}
          className={`rounded-full px-3 py-1 text-sm font-medium leading-snug sm:text-base ${
            item.gift
              ? "border border-sanad-gold bg-sanad-gold/15 text-sanad-ink"
              : "border border-sanad-green/20 bg-white text-sanad-ink"
          }`}
        >
          <span className="font-bold text-sanad-green">{formatGrams(item.grams)}</span> {item.name}
          {item.gift && <span aria-hidden> 🎁</span>}
        </li>
      ))}
    </ul>
  );
}
