import { linearTiming, TransitionSeries } from "@remotion/transitions";
import { fade } from "@remotion/transitions/fade";
import { slide } from "@remotion/transitions/slide";
import { wipe } from "@remotion/transitions/wipe";
import { Contact } from "./Contact";
import { LogoReveal } from "./LogoReveal";
import { Opening } from "./Opening";
import { Services } from "./Services";
import { Brand } from "./theme";
import { MidRangeTier, PremiumTier } from "./Tiers";
import { Vehicles } from "./Vehicles";

export type ZnsIntroProps = {
  premiumBrands: Brand[];
  midRangeBrands: Brand[];
  phone: string;
  website: string;
  address: string;
};

// ZNS Tyres promo (16:9, ~31s):
// Opening -> Logo -> Services -> Premium -> Mid-Range -> Vehicles -> Contact.
// Total = 90+120+180+165+165+105+180 - 6*12 = 933 frames. Keep Root.tsx in sync.
export const ZnsIntro: React.FC<ZnsIntroProps> = ({
  premiumBrands,
  midRangeBrands,
  phone,
  website,
  address,
}) => {
  return (
    <TransitionSeries name="ZNS timeline">
      <TransitionSeries.Sequence name="Opening" durationInFrames={90}>
        <Opening />
      </TransitionSeries.Sequence>
      <TransitionSeries.Transition
        presentation={fade()}
        timing={linearTiming({ durationInFrames: 12 })}
      />
      <TransitionSeries.Sequence name="Logo" durationInFrames={120}>
        <LogoReveal />
      </TransitionSeries.Sequence>
      <TransitionSeries.Transition
        presentation={wipe({ direction: "from-right" })}
        timing={linearTiming({ durationInFrames: 12 })}
      />
      <TransitionSeries.Sequence name="Services" durationInFrames={180}>
        <Services />
      </TransitionSeries.Sequence>
      <TransitionSeries.Transition
        presentation={slide({ direction: "from-right" })}
        timing={linearTiming({ durationInFrames: 12 })}
      />
      <TransitionSeries.Sequence name="Premium" durationInFrames={165}>
        <PremiumTier brands={premiumBrands} />
      </TransitionSeries.Sequence>
      <TransitionSeries.Transition
        presentation={slide({ direction: "from-bottom" })}
        timing={linearTiming({ durationInFrames: 12 })}
      />
      <TransitionSeries.Sequence name="Mid-Range" durationInFrames={165}>
        <MidRangeTier brands={midRangeBrands} />
      </TransitionSeries.Sequence>
      <TransitionSeries.Transition
        presentation={wipe({ direction: "from-left" })}
        timing={linearTiming({ durationInFrames: 12 })}
      />
      <TransitionSeries.Sequence name="Vehicles" durationInFrames={105}>
        <Vehicles />
      </TransitionSeries.Sequence>
      <TransitionSeries.Transition
        presentation={slide({ direction: "from-right" })}
        timing={linearTiming({ durationInFrames: 12 })}
      />
      <TransitionSeries.Sequence name="Contact" durationInFrames={180}>
        <Contact phone={phone} website={website} address={address} />
      </TransitionSeries.Sequence>
    </TransitionSeries>
  );
};
