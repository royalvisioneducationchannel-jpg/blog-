import { Audio } from "@remotion/media";
import { AbsoluteFill, Sequence, staticFile } from "remotion";
import { Finish, Flash, StripeWipe } from "../zns/fx";
import { CompanySection } from "./CompanySection";
import { GroupIntro } from "./GroupIntro";
import { GroupOutro } from "./GroupOutro";
import { companies } from "./theme";

// Timing must match scripts/make_bsa_audio.py (120 BPM: 1 beat = 15 frames).
export const INTRO = 240;
export const SECTION = 255;
export const OUTRO_AT = INTRO + SECTION * companies.length; // 2025
export const BSA_TOTAL = OUTRO_AT + 210; // 2235

export const BsaVideo: React.FC = () => {
  return (
    <AbsoluteFill style={{ backgroundColor: "#041C39" }}>
      <Sequence durationInFrames={INTRO}>
        <GroupIntro />
      </Sequence>
      {companies.map((c, i) => (
        <Sequence
          key={c.name}
          from={INTRO + i * SECTION}
          durationInFrames={SECTION}
        >
          <CompanySection company={c} />
        </Sequence>
      ))}
      <Sequence from={OUTRO_AT}>
        <GroupOutro />
      </Sequence>

      {/* Brand-colour stripe wipes cover each cut (full cover at +10). */}
      {companies.map((c, i) => (
        <Sequence
          key={`wipe-${c.name}`}
          from={INTRO + i * SECTION - 10}
          durationInFrames={20}
        >
          <StripeWipe
            colors={[
              c.primary,
              c.dark,
              "#D39B1F",
              c.dark,
              c.primary,
              "#041C39",
            ]}
          />
        </Sequence>
      ))}
      <Sequence from={OUTRO_AT - 10} durationInFrames={20}>
        <StripeWipe
          colors={[
            "#D39B1F",
            "#041C39",
            "#B67F0E",
            "#082D59",
            "#D39B1F",
            "#041C39",
          ]}
        />
      </Sequence>
      <Sequence from={OUTRO_AT} durationInFrames={10}>
        <Flash />
      </Sequence>

      <Finish />
      <Audio src={staticFile("bsa/soundtrack.mp3")} />
    </AbsoluteFill>
  );
};
