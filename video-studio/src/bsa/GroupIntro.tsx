import { Video } from "@remotion/media";
import {
  AbsoluteFill,
  Easing,
  Img,
  interpolate,
  Sequence,
  staticFile,
  useCurrentFrame,
} from "remotion";
import { Camera, Flash, Slam } from "../zns/fx";
import { CircleBurst, LightStreak, Particles, rgbShadow } from "./mfx";
import { headingFont, serifFont } from "./theme";

const clamp = { extrapolateLeft: "clamp", extrapolateRight: "clamp" } as const;
const NAVY = "#041C39";
const GOLD = "#D39B1F";

const WORDS = ["AUTOMOTIVE.", "TECHNOLOGY.", "CLEANING.", "CHARITY."];

// 0-68: sectors hit on the beat over the skyline.
const SectorHits: React.FC = () => {
  const frame = useCurrentFrame();
  const idx = Math.min(3, Math.max(0, Math.floor((frame - 8) / 15)));
  return (
    <AbsoluteFill>
      <Video
        src={staticFile("bsa/clips/skyline.mp4")}
        muted
        objectFit="cover"
        style={{ width: "100%", height: "100%" }}
      />
      <AbsoluteFill
        style={{
          background: `linear-gradient(180deg, ${NAVY}CC 0%, ${NAVY}99 50%, ${NAVY}EE 100%)`,
        }}
      />
      <AbsoluteFill style={{ justifyContent: "center", alignItems: "center" }}>
        {frame >= 8 ? (
          <Sequence from={8 + idx * 15} layout="none">
            <Camera punch={1.3} push={1.04}>
              <AbsoluteFill
                style={{ justifyContent: "center", alignItems: "center" }}
              >
                <Slam
                  from={2.6}
                  style={{
                    fontFamily: headingFont,
                    fontWeight: 900,
                    fontSize: 190,
                    letterSpacing: 6,
                    color: idx % 2 === 0 ? "#FFFFFF" : GOLD,
                    textShadow: rgbShadow(frame - 8 - idx * 15, 0, 6, 20),
                  }}
                >
                  {WORDS[idx]}
                </Slam>
              </AbsoluteFill>
            </Camera>
          </Sequence>
        ) : null}
      </AbsoluteFill>
      {[8, 23, 38, 53].map((w) => (
        <LightStreak key={w} at={w} y={540} color={GOLD} len={12} />
      ))}
    </AbsoluteFill>
  );
};

// 68-120: "EIGHT BUSINESSES. / ONE VISION." over the business clip.
const OneVision: React.FC = () => {
  return (
    <Camera punch={1.15} push={1.08}>
      <Video
        src={staticFile("bsa/clips/business.mp4")}
        muted
        objectFit="cover"
        style={{ width: "100%", height: "100%" }}
      />
      <AbsoluteFill style={{ backgroundColor: `${NAVY}B3` }} />
      <AbsoluteFill
        style={{
          justifyContent: "center",
          alignItems: "center",
          flexDirection: "column",
          gap: 10,
        }}
      >
        <Slam
          from={1.8}
          style={{
            fontFamily: headingFont,
            fontWeight: 900,
            fontSize: 150,
            color: "#FFFFFF",
          }}
        >
          EIGHT BUSINESSES.
        </Slam>
        <Slam
          at={30}
          from={2.4}
          style={{
            fontFamily: headingFont,
            fontWeight: 900,
            fontSize: 150,
            color: GOLD,
          }}
        >
          ONE VISION.
        </Slam>
      </AbsoluteFill>
    </Camera>
  );
};

// 120-240: BS Alliance logo slam on a cream stage with gold shockwaves.
const LogoReveal: React.FC = () => {
  const frame = useCurrentFrame();
  const line = interpolate(frame, [22, 40], [0, 1], {
    ...clamp,
    easing: Easing.out(Easing.cubic),
  });
  const shine = interpolate(frame, [26, 50], [-60, 160], clamp);

  return (
    <Camera punch={1.2} shake={14} push={1.05}>
      <AbsoluteFill
        style={{
          background:
            "radial-gradient(circle at 50% 42%, #FFFFFF 0%, #F6F1E6 55%, #E7DCC4 100%)",
        }}
      />
      {/* Gold shockwave rings */}
      {[0, 6, 12].map((d) => {
        const r = interpolate(frame, [d, d + 30], [0, 1400], {
          ...clamp,
          easing: Easing.out(Easing.cubic),
        });
        return (
          <div
            key={d}
            style={{
              position: "absolute",
              left: 960 - r / 2,
              top: 400 - r / 2,
              width: r,
              height: r,
              borderRadius: "50%",
              border: `${10 - d / 2}px solid ${GOLD}`,
              opacity: interpolate(frame, [d, d + 30], [0.9, 0], clamp),
            }}
          />
        );
      })}
      {/* Navy and gold shards from the corners */}
      {[
        { c: NAVY, at: "polygon(0 0, 34% 0, 0 46%)", from: [-400, -300] },
        { c: GOLD, at: "polygon(0 0, 22% 0, 0 30%)", from: [-400, -300] },
        {
          c: NAVY,
          at: "polygon(100% 100%, 66% 100%, 100% 54%)",
          from: [400, 300],
        },
        {
          c: GOLD,
          at: "polygon(100% 100%, 78% 100%, 100% 70%)",
          from: [400, 300],
        },
      ].map((s, i) => {
        const p = interpolate(frame, [2 + i, 16 + i], [1, 0], {
          ...clamp,
          easing: Easing.out(Easing.cubic),
        });
        return (
          <AbsoluteFill
            key={i}
            style={{
              backgroundColor: s.c,
              clipPath: s.at,
              translate: `${s.from[0] * p}px ${s.from[1] * p}px`,
            }}
          />
        );
      })}
      <AbsoluteFill
        style={{ justifyContent: "center", alignItems: "center", top: -90 }}
      >
        <Slam from={3}>
          <div style={{ position: "relative", overflow: "hidden" }}>
            <Img
              src={staticFile("bsa/logos/bsalliance.jpeg")}
              style={{
                width: 690,
                height: 460,
                objectFit: "contain",
                mixBlendMode: "multiply",
              }}
            />
            <div
              style={{
                position: "absolute",
                inset: 0,
                background: `linear-gradient(105deg, rgba(255,255,255,0) ${shine - 20}%, rgba(255,255,255,0.75) ${shine}%, rgba(255,255,255,0) ${shine + 20}%)`,
                mixBlendMode: "screen",
              }}
            />
          </div>
        </Slam>
      </AbsoluteFill>
      <div
        style={{
          position: "absolute",
          top: 700,
          left: 0,
          width: "100%",
          display: "flex",
          flexDirection: "column",
          alignItems: "center",
          gap: 18,
        }}
      >
        <div
          style={{
            width: 640 * line,
            height: 4,
            backgroundColor: GOLD,
          }}
        />
        <div
          style={{
            fontFamily: serifFont,
            fontWeight: 700,
            fontSize: 64,
            letterSpacing: 14,
            color: NAVY,
            opacity: interpolate(frame, [24, 36], [0, 1], clamp),
            translate: `0px ${interpolate(frame, [24, 40], [30, 0], clamp)}px`,
          }}
        >
          GROUP OF COMPANIES
        </div>
        <div
          style={{
            fontFamily: headingFont,
            fontWeight: 700,
            fontSize: 40,
            color: GOLD,
            opacity: interpolate(frame, [45, 58], [0, 1], clamp),
          }}
        >
          Stronger Together.
        </div>
        <div
          style={{
            fontFamily: headingFont,
            fontWeight: 500,
            fontSize: 28,
            letterSpacing: 6,
            color: `${NAVY}AA`,
            opacity: interpolate(frame, [60, 72], [0, 1], clamp),
          }}
        >
          MILTON KEYNES · UNITED KINGDOM
        </div>
      </div>
    </Camera>
  );
};

export const GroupIntro: React.FC = () => {
  return (
    <AbsoluteFill style={{ backgroundColor: NAVY }}>
      <Sequence durationInFrames={68}>
        <SectorHits />
      </Sequence>
      <Sequence from={68} durationInFrames={52}>
        <OneVision />
      </Sequence>
      <Sequence from={120}>
        <LogoReveal />
        <Particles color={GOLD} count={36} seed="intro" />
        <CircleBurst color={GOLD} ring={NAVY} x={960} y={400} />
        <LightStreak at={26} y={400} color={GOLD} len={18} />
        <Flash />
      </Sequence>
    </AbsoluteFill>
  );
};
