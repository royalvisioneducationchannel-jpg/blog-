import { BrandTier } from "./BrandTier";
import { Brand } from "./theme";

type BrandsProps = { brands: Brand[] };

export const PremiumTier: React.FC<BrandsProps> = ({ brands }) => (
  <BrandTier
    label="PREMIUM"
    title="PREMIUM TYRES"
    description="The best-known names in tyres."
    brands={brands}
  />
);

export const MidRangeTier: React.FC<BrandsProps> = ({ brands }) => (
  <BrandTier
    label="MID-RANGE"
    title="MID-RANGE TYRES"
    description="Established names that balance price and quality."
    brands={brands}
  />
);
