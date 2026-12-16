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
                SEVEN BUSINESSES.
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
            {/* Seven company logos */}
            <div style={{ display: "flex", gap: 24, marginTop: 50 }}>
              {companies.map((c, i) => (
                <Slam key={c.name} at={30 + i * 6} from={0.3}>
                  <div
                    style={{
                      width: 210,
                      height: 210,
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
                      style={{ width: 180, height: 180, objectFit: "contain" }}
                    />
                  </div>
                </Slam>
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
      <Sequence from={90} durationInFrames={10}>
        <Flash color={GOLD} length={6} />
      </Sequence>
      <Sequence from={180} durationInFrames={10}>
        <Flash />
      </Sequence>
    </AbsoluteFill>
  );
};
