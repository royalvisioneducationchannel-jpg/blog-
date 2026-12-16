import { TierScene } from "./TierScene";

type BrandsProps = { brands: string[] };

export const PremiumScene: React.FC<BrandsProps> = ({ brands }) => (
  <TierScene
    label="PREMIUM"
    title="PREMIUM TYRES"
    description="The best-known names in tyres."
    brands={brands}
  />
);

export const MidRangeScene: React.FC<BrandsProps> = ({ brands }) => (
  <TierScene
    label="MID-RANGE"
    title="MID-RANGE TYRES"
    description="Established names that balance price and quality."
    brands={brands}
  />
);
