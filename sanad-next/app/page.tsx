import HeroSlider from "@/components/HeroSlider";
import TrustStrip from "@/components/TrustStrip";
import OfferCard from "@/components/OfferCard";
import Reveal from "@/components/Reveal";
import { featuredOffers, sortedOffers } from "@/lib/pricing";

// Re-render hourly so deadline-based prices/texts switch automatically after `endsAt`.
export const revalidate = 3600;

export default function HomePage() {
  const slides = featuredOffers();
  return (
    <>
      <h1 className="sr-only">سند — منتجات طبيعية بتوصيل مجاني لكل مصر طول ديسمبر</h1>
      <HeroSlider offers={slides} />
      <TrustStrip />

      <section id="offers" className="container-x py-8" aria-labelledby="offers-title">
        <Reveal>
          <h2 id="offers-title" className="font-cairo text-2xl font-extrabold text-sanad-green sm:text-3xl">
            عروض ديسمبر
          </h2>
          <p className="mt-1 text-sanad-ink/75">كل عرض بالجرامات بالظبط — والتوصيل مجاني.</p>
        </Reveal>
        <div className="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
          {sortedOffers().map((o, i) => (
            <Reveal key={o.slug} delay={(i % 3) * 0.06}>
              <OfferCard offer={o} />
            </Reveal>
          ))}
        </div>
      </section>
    </>
  );
}
