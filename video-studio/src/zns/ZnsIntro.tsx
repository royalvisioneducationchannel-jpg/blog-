import { linearTiming, TransitionSeries } from "@remotion/transitions";
import { fade } from "@remotion/transitions/fade";
import { slide } from "@remotion/transitions/slide";
import { Cta } from "./Cta";
import { Hero } from "./Hero";
import { MidRangeScene, PremiumScene } from "./TierScenes";

export type ZnsIntroProps = {
  premiumBrands: string[];
  midRangeBrands: string[];
  website: string;
};

// ZNS Tyres intro (16:9): Hero -> Premium -> Mid-Range -> CTA.
// Total = 105 + 150 + 150 + 120 - 3*15 = 480 frames (16s). Keep Root.tsx in sync.
export const ZnsIntro: React.FC<ZnsIntroProps> = ({
  premiumBrands,
  midRangeBrands,
  website,
}) => {
  return (
    <TransitionSeries name="ZNS timeline">
      <TransitionSeries.Sequence name="Hero" durationInFrames={105}>
        <Hero />
      </TransitionSeries.Sequence>
      <TransitionSeries.Transition
        presentation={slide({ direction: "from-right" })}
        timing={linearTiming({ durationInFrames: 15 })}
      />
      <TransitionSeries.Sequence name="Premium" durationInFrames={150}>
        <PremiumScene brands={premiumBrands} />
      </TransitionSeries.Sequence>
      <TransitionSeries.Transition
        presentation={slide({ direction: "from-right" })}
        timing={linearTiming({ durationInFrames: 15 })}
      />
      <TransitionSeries.Sequence name="Mid-Range" durationInFrames={150}>
        <MidRangeScene brands={midRangeBrands} />
      </TransitionSeries.Sequence>
      <TransitionSeries.Transition
        presentation={fade()}
        timing={linearTiming({ durationInFrames: 15 })}
      />
      <TransitionSeries.Sequence name="CTA" durationInFrames={120}>
        <Cta website={website} />
      </TransitionSeries.Sequence>
    </TransitionSeries>
  );
};
