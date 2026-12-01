"use client";

import { useCallback, useEffect, useRef, useState } from "react";
import Image from "next/image";
import Link from "next/link";
import useEmblaCarousel from "embla-carousel-react";
import Autoplay from "embla-carousel-autoplay";
import { ChevronLeft, ChevronRight } from "lucide-react";
import type { Offer } from "@/data/offers";
import { getOfferView } from "@/lib/pricing";
import { formatDayMonth, formatNumber } from "@/lib/format";
import { buildWhatsAppLink, offerMessage } from "@/lib/whatsapp";
import Price from "./Price";
import OfferItems from "./OfferItems";
import OrderButton from "./OrderButton";
import WhatsAppLink from "./WhatsAppLink";

function Slide({ offer, index, total, priority }: { offer: Offer; index: number; total: number; priority: boolean }) {
  const v = getOfferView(offer);
  return (
    <article
      role="group"
      aria-roledescription="شريحة"
      aria-label={`${index + 1} من ${total}: ${offer.title}`}
      className="relative min-w-0 flex-[0_0_100%] overflow-hidden"
      style={{ background: `linear-gradient(135deg, ${offer.accent}26 0%, #F7F3EA 62%)` }}
    >
      <div className="container-x grid items-center gap-5 pb-14 pt-5 sm:gap-8 lg:grid-cols-2 lg:gap-12 lg:pb-16 lg:pt-8">
        {/* Photo — first column = right side in RTL. The product is the hero. */}
        <div className="relative">
          <div
            className="absolute inset-4 rounded-full opacity-40 blur-3xl"
            style={{ background: offer.accent }}
            aria-hidden
          />
          <div className="relative mx-auto aspect-[5/4] w-full max-w-xl overflow-hidden rounded-3xl bg-white shadow-soft lg:aspect-[4/3] lg:max-w-none">
            <Image
              src={offer.image}
              alt={`${offer.title} — ${offer.items.map((i) => i.name).join("، ")}`}
              fill
              priority={priority}
              sizes="(min-width: 1024px) 560px, 100vw"
              className="object-cover"
            />
          </div>
        </div>

        {/* Copy */}
        <div className="space-y-4">
          <p className="inline-flex items-center gap-2 rounded-full bg-white/80 px-3 py-1 text-sm font-bold shadow-card">
            <span className="h-2.5 w-2.5 rounded-full" style={{ background: offer.accent }} aria-hidden />
            عروض ديسمبر
          </p>
          <h2 className="font-cairo text-3xl font-extrabold leading-tight text-sanad-green sm:text-4xl lg:text-5xl">
            <Link href={`/offers/${offer.slug}`} className="hover:underline">{offer.title}</Link>
          </h2>
          <p className="text-lg text-sanad-ink/80">{offer.shortPitch}</p>

          <OfferItems offer={offer} />

          <div className="space-y-2">
            <div className="flex flex-wrap items-center gap-x-4 gap-y-2">
              <Price value={v.price} compareAt={v.compareAt} size="xl" />
              {v.savings && (
                <span className="rounded-full bg-sanad-green px-3 py-1 font-cairo text-sm font-bold text-white">
                  وفّر {formatNumber(v.savings)} جنيه
                </span>
              )}
            </div>
            {v.tier && (
              <p className="inline-block rounded-lg bg-sanad-gold/20 px-3 py-1 font-cairo font-bold">
                الكيسين بـ{formatNumber(v.tier.price)} جنيه
              </p>
            )}
            {v.endsAt && <p className="font-medium text-sanad-ink/75">العرض لحد {formatDayMonth(v.endsAt)}</p>}
          </div>

          <div className="flex flex-col gap-3 sm:flex-row">
            <OrderButton lines={[{ kind: "offer", slug: offer.slug, qty: 1 }]} className="btn btn-primary sm:min-w-44">
              اطلب دلوقتي
            </OrderButton>
            <WhatsAppLink href={buildWhatsAppLink(offerMessage(offer, v.price))} className="btn btn-whatsapp sm:min-w-44">
              اسأل على واتساب
            </WhatsAppLink>
          </div>
        </div>
      </div>
    </article>
  );
}

export default function HeroSlider({ offers }: { offers: Offer[] }) {
  const autoplay = useRef(
    Autoplay({ delay: 5000, stopOnInteraction: false, stopOnMouseEnter: true, playOnInit: true }),
  );
  const [emblaRef, embla] = useEmblaCarousel({ loop: true, direction: "rtl", duration: 28 }, [autoplay.current]);
  const [selected, setSelected] = useState(0);
  const resumeTimer = useRef<ReturnType<typeof setTimeout>>();

  useEffect(() => {
    if (!embla) return;
    const onSelect = () => setSelected(embla.selectedScrollSnap());
    onSelect();
    embla.on("select", onSelect).on("reInit", onSelect);
    return () => {
      embla.off("select", onSelect).off("reInit", onSelect);
    };
  }, [embla]);

  // Respect prefers-reduced-motion: no autoplay at all.
  useEffect(() => {
    const mq = window.matchMedia("(prefers-reduced-motion: reduce)");
    const apply = () => {
      if (mq.matches) autoplay.current.stop();
    };
    apply();
    mq.addEventListener("change", apply);
    return () => mq.removeEventListener("change", apply);
  }, [embla]);

  const pause = useCallback(() => {
    clearTimeout(resumeTimer.current);
    autoplay.current.stop();
  }, []);
  const resume = useCallback((delay = 0) => {
    if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;
    clearTimeout(resumeTimer.current);
    resumeTimer.current = setTimeout(() => autoplay.current.play(), delay);
  }, []);

  useEffect(() => () => clearTimeout(resumeTimer.current), []);

  // In RTL the "next" slide is on the left, so ArrowLeft = next.
  const onKeyDown = (e: React.KeyboardEvent) => {
    if (e.target instanceof HTMLElement && ["INPUT", "TEXTAREA", "SELECT"].includes(e.target.tagName)) return;
    if (e.key === "ArrowLeft") embla?.scrollNext();
    if (e.key === "ArrowRight") embla?.scrollPrev();
  };

  return (
    <section
      aria-roledescription="سلايدر"
      aria-label="عروض ديسمبر"
      className="relative"
      onKeyDown={onKeyDown}
      onTouchStart={pause}
      onTouchEnd={() => resume(4000)}
      onTouchCancel={() => resume(4000)}
      onFocus={pause}
      onBlur={() => resume(1000)}
    >
      <div className="overflow-hidden" ref={emblaRef}>
        <div className="flex">
          {offers.map((o, i) => (
            <Slide key={o.slug} offer={o} index={i} total={offers.length} priority={i === 0} />
          ))}
        </div>
      </div>

      {/* Arrows (prev = right side in RTL) */}
      <button
        type="button"
        onClick={() => embla?.scrollPrev()}
        aria-label="العرض السابق"
        className="absolute right-2 top-[28%] hidden h-11 w-11 place-items-center rounded-full bg-white/90 text-sanad-green shadow-card hover:bg-white sm:grid lg:top-1/2"
      >
        <ChevronRight className="h-6 w-6" />
      </button>
      <button
        type="button"
        onClick={() => embla?.scrollNext()}
        aria-label="العرض التالي"
        className="absolute left-2 top-[28%] hidden h-11 w-11 place-items-center rounded-full bg-white/90 text-sanad-green shadow-card hover:bg-white sm:grid lg:top-1/2"
      >
        <ChevronLeft className="h-6 w-6" />
      </button>

      {/* Dots */}
      <div className="absolute inset-x-0 bottom-4 flex justify-center gap-2" role="tablist" aria-label="اختار العرض">
        {offers.map((o, i) => (
          <button
            key={o.slug}
            type="button"
            role="tab"
            aria-selected={selected === i}
            aria-label={`اعرض ${o.title}`}
            onClick={() => embla?.scrollTo(i)}
            className="grid h-6 w-6 place-items-center"
          >
            <span
              className={`block h-2.5 rounded-full transition-all ${
                selected === i ? "w-7 bg-sanad-green" : "w-2.5 bg-sanad-green/30"
              }`}
            />
          </button>
        ))}
      </div>
    </section>
  );
}
