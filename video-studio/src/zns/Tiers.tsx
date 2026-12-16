import { Brand } from "./theme";
import { TierShowcase } from "./TierShowcase";

type BrandsProps = { brands: Brand[] };

export const PremiumTier: React.FC<BrandsProps> = ({ brands }) => (
  <TierShowcase
    label="PREMIUM"
    title="PREMIUM TYRES"
    description="The best-known names in tyres."
    brands={brands}
  />
);

export const MidRangeTier: React.FC<BrandsProps> = ({ brands }) => (
  <TierShowcase
    label="MID-RANGE"
    title="MID-RANGE TYRES"
    description="Established names that balance price and quality."
    brands={brands}
  />
);
