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
import { CircleBurst, LightStreak, overshoot, Particles } from "./mfx";
import { companies, headingFont, serifFont } from "./theme";

const clamp = { extrapolateLeft: "clamp", extrapolateRight: "clamp" } as const;
const NAVY = "#041C39";
const GOLD = "#D39B1F";

// 210 frames: headline, 7 company logos slam in, BS Alliance card, contact, final sting at 180.
export const GroupOutro: React.FC = () => {
  const frame = useCurrentFrame();
  const pulse = 1 + interpolate(frame, [180, 186, 200], [0, 0.05, 0], clamp);
  const fadeOut = interpolate(frame, [196, 210], [1, 0], clamp);

  return (
    <AbsoluteFill style={{ backgroundColor: "#000000" }}>
      <AbsoluteFill style={{ opacity: fadeOut }}>
        <Camera punch={1.15} push={1.06}>
          <Video
            src={staticFile("bsa/clips/skyline.mp4")}
            muted
            loop
            playbackRate={0.5}
            objectFit="cover"
            style={{ width: "100%", height: "100%", opacity: 0.35 }}
          />
          <AbsoluteFill
            style={{
              background: `radial-gradient(ellipse at 50% 40%, #0B3A70E6 0%, ${NAVY}F5 70%)`,
            }}
          />
          <AbsoluteFill
            style={{
              alignItems: "center",
              paddingTop: 90,
              flexDirection: "column",
              gap: 6,
              scale: `${pulse}`,
            }}
          >
            <div style={{ display: "flex", gap: 34 }}>
              <Slam
                from={1.8}
                style={{
                  fontFamily: headingFont,
                  fontWeight: 900,
                  fontSize: 84,
                  color: "#FFFFFF",
                }}
              >
                EIGHT BUSINESSES.
              </Slam>
              <Slam
                at={15}
                from={2.2}
                style={{
                  fontFamily: headingFont,
                  fontWeight: 900,
                  fontSize: 84,
                  color: GOLD,
                }}
              >
                ONE VISION.
              </Slam>
            </div>
            {/* Company logos */}
            <div style={{ display: "flex", gap: 20, marginTop: 50 }}>
              {companies.map((c, i) => (
                <div
                  key={c.name}
                  style={{
                    perspective: 900,
                    opacity: frame < 30 + i * 6 ? 0 : 1,
                  }}
                >
                  <div
                    style={{
                      scale: `${interpolate(frame, [30 + i * 6, 42 + i * 6], [0.2, 1], { ...clamp, easing: overshoot })}`,
                      rotate: `y ${interpolate(frame, [30 + i * 6, 42 + i * 6], [180, 0], clamp)}deg`,
                      translate: `0px ${interpolate(frame, [30 + i * 6, 42 + i * 6], [-200, 0], { ...clamp, easing: overshoot })}px`,
                      width: 190,
                      height: 190,
                      borderRadius: 20,
                      backgroundColor: "#FFFFFF",
                      boxShadow: `0 18px 40px rgba(0,0,0,0.45), 0 0 0 4px ${c.primary}`,
                      display: "flex",
                      justifyContent: "center",
                      alignItems: "center",
                      overflow: "hidden",
                    }}
                  >
                    <Img
                      src={staticFile(`bsa/logos/${c.logo}`)}
                      style={{ width: 162, height: 162, objectFit: "contain" }}
                    />
                  </div>
                </div>
              ))}
            </div>
            {/* BS Alliance card */}
            <Slam at={90} from={2.4}>
              <div
                style={{
                  marginTop: 50,
                  display: "flex",
                  alignItems: "center",
                  gap: 36,
                  padding: "18px 44px 18px 18px",
                  borderRadius: 24,
                  backgroundColor: "#FFFFFF",
                  boxShadow: `0 0 0 5px ${GOLD}, 0 24px 60px rgba(0,0,0,0.5)`,
                }}
              >
                <Img
                  src={staticFile("bsa/logos/bsalliance.jpeg")}
                  style={{ width: 300, height: 200, objectFit: "contain" }}
                />
                <div
                  style={{ display: "flex", flexDirection: "column", gap: 10 }}
                >
                  <div
                    style={{
                      fontFamily: serifFont,
                      fontWeight: 700,
                      fontSize: 50,
                      letterSpacing: 6,
                      color: NAVY,
                    }}
                  >
                    BS GROUP OF COMPANIES
                  </div>
                  <div
                    style={{
                      fontFamily: headingFont,
                      fontWeight: 800,
                      fontSize: 34,
                      color: GOLD,
                    }}
                  >
                    bsalliance.co.uk · 0800 246 5518
                  </div>
                </div>
              </div>
            </Slam>
            <div
              style={{
                marginTop: 26,
                fontFamily: headingFont,
                fontWeight: 600,
                fontSize: 30,
                letterSpacing: 8,
                color: "#FFFFFFCC",
                opacity: interpolate(frame, [110, 124], [0, 1], clamp),
                translate: `0px ${interpolate(frame, [110, 126], [24, 0], {
                  ...clamp,
                  easing: Easing.out(Easing.cubic),
                })}px`,
              }}
            >
              STRONGER TOGETHER · MILTON KEYNES
            </div>
          </AbsoluteFill>
        </Camera>
      </AbsoluteFill>
      <Particles color={GOLD} count={30} seed="outro" />
      <Sequence from={88} durationInFrames={40}>
        <CircleBurst color={GOLD} ring="#FFFFFF" x={960} y={760} />
      </Sequence>
      <Sequence from={90} durationInFrames={10}>
        <Flash color={GOLD} length={6} />
      </Sequence>
      <LightStreak at={100} y={760} color="#FFFFFF" len={18} />
      <Sequence from={180} durationInFrames={10}>
        <Flash />
      </Sequence>
    </AbsoluteFill>
  );
};
