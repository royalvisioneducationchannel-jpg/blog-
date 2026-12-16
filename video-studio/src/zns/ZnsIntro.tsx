import { Audio } from "@remotion/media";
import { AbsoluteFill, Sequence, staticFile } from "remotion";
import { Finale } from "./Finale";
import { Finish, Flash, StripeWipe } from "./fx";
import { IntroHook } from "./IntroHook";
import { LogoDrop } from "./LogoDrop";
import { ServiceCuts } from "./ServiceCuts";
import { Brand } from "./theme";
import { MidRangeTier, PremiumTier } from "./Tiers";

export type ZnsIntroProps = {
  premiumBrands: Brand[];
  midRangeBrands: Brand[];
  phone: string;
  website: string;
  address: string;
};

// ZNS Tyres motion-graphics promo, 30s at 30fps, cut to a 120 BPM soundtrack
// (1 beat = 15 frames). Section frames match scripts/make_zns_audio.py:
// hook 0 | logo drop 120 | services 210 | premium 390 | mid-range 570 | finale 750.
export const ZnsIntro: React.FC<ZnsIntroProps> = ({
  premiumBrands,
  midRangeBrands,
  phone,
  website,
  address,
}) => {
  return (
    <AbsoluteFill style={{ backgroundColor: "#000000" }}>
      <Audio name="Soundtrack" src={staticFile("zns/soundtrack.mp3")} />
      <Sequence name="Hook" durationInFrames={120}>
        <IntroHook />
      </Sequence>
      <Sequence name="Logo drop" from={120} durationInFrames={90}>
        <LogoDrop />
      </Sequence>
      <Sequence name="Services" from={210} durationInFrames={180}>
        <ServiceCuts />
      </Sequence>
      <Sequence name="Premium" from={390} durationInFrames={180}>
        <PremiumTier brands={premiumBrands} />
      </Sequence>
      <Sequence name="Mid-Range" from={570} durationInFrames={180}>
        <MidRangeTier brands={midRangeBrands} />
      </Sequence>
      <Sequence name="Finale" from={750} durationInFrames={150}>
        <Finale phone={phone} website={website} address={address} />
      </Sequence>
      <Sequence name="Flash drop" from={120} durationInFrames={10}>
        <Flash length={9} />
      </Sequence>
      <Sequence name="Flash services" from={210} durationInFrames={8}>
        <Flash color="#E00000" length={6} />
      </Sequence>
      <Sequence name="Wipe premium" from={380} durationInFrames={20}>
        <StripeWipe />
      </Sequence>
      <Sequence name="Wipe mid-range" from={560} durationInFrames={20}>
        <StripeWipe />
      </Sequence>
      <Sequence name="Wipe finale" from={740} durationInFrames={20}>
        <StripeWipe />
      </Sequence>
      <Finish />
    </AbsoluteFill>
  );
};
