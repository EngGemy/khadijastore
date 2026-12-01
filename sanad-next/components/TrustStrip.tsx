import { Banknote, Leaf, Package, Truck } from "lucide-react";

const badges = [
  { icon: Truck, title: "توصيل مجاني", text: "لكل محافظات مصر طول شهر ديسمبر" },
  { icon: Banknote, title: "الدفع عند الاستلام", text: "مفيش دفع مقدم — تدفع وإنت مستلم" },
  { icon: Package, title: "٢–٣ أيام", text: "التوصيل لحد باب البيت" },
  { icon: Leaf, title: "منتجات طبيعية", text: "مختارة بجودة عالية" },
];

export default function TrustStrip() {
  return (
    <section aria-label="مميزات سند" className="container-x py-8">
      <ul className="grid grid-cols-2 gap-3 lg:grid-cols-4">
        {badges.map(({ icon: Icon, title, text }) => (
          <li key={title} className="flex items-start gap-3 rounded-2xl bg-white p-4 shadow-card">
            <span className="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-sanad-green/10 text-sanad-green">
              <Icon className="h-6 w-6" aria-hidden />
            </span>
            <span>
              <span className="block font-cairo font-bold leading-tight text-sanad-green">{title}</span>
              <span className="mt-1 block text-sm leading-snug text-sanad-ink/75">{text}</span>
            </span>
          </li>
        ))}
      </ul>
    </section>
  );
}
