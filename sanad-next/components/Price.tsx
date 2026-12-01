import { formatNumber } from "@/lib/format";

type Props = {
  value: number;
  /** Shown struck-through ONLY when provided and higher than value. */
  compareAt?: number;
  size?: "sm" | "md" | "lg" | "xl";
  className?: string;
};

const sizes = {
  sm: "text-lg",
  md: "text-2xl",
  lg: "text-3xl sm:text-4xl",
  xl: "text-4xl sm:text-5xl",
};

export default function Price({ value, compareAt, size = "md", className = "" }: Props) {
  const showCompare = compareAt !== undefined && compareAt > value;
  return (
    <div className={`flex flex-wrap items-baseline gap-x-3 gap-y-0 ${className}`}>
      <span className={`font-cairo font-extrabold text-sanad-gold-deep ${sizes[size]}`}>
        {formatNumber(value)}
        <span className="mr-1 text-[0.5em] font-bold">جنيه</span>
      </span>
      {showCompare && (
        <span className="font-cairo text-base text-neutral-500 line-through decoration-neutral-400">
          <span className="sr-only">بدل </span>
          {formatNumber(compareAt)}
        </span>
      )}
    </div>
  );
}
