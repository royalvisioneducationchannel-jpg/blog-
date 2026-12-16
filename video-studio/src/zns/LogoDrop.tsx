import {
  AbsoluteFill,
  Easing,
  Img,
  interpolate,
  staticFile,
  useCurrentFrame,
} from "remotion";
import { Camera } from "./fx";
import { bodyFont } from "./theme";

const clamp = { extrapolateLeft: "clamp", extrapolateRight: "clamp" } as const;

// The drop: logo slams onto a white stage with shake, shockwave rings,
// radial burst lines and a light sweep; tagline and location follow.
export const LogoDrop: React.FC = () => {
  const frame = useCurrentFrame();
  const p = interpolate(frame, [0, 8], [0, 1], {
    ...clamp,
    easing: Easing.out(Easing.back(1.6)),
  });

  return (
    <Camera punch={1} shake={34} push={1.08}>
      <AbsoluteFill
        style={{
          background:
            "radial-gradient(circle at 50% 45%, #FFFFFF 0%, #DADADA 85%)",
        }}
      />
      {/* Radial burst lines */}
      <AbsoluteFill style={{ justifyContent: "center", alignItems: "center" }}>
        {Array.from({ length: 24 }, (_, i) => (
          <div
            key={i}
            style={{
              position: "absolute",
              width: 1400,
              height: i % 2 ? 6 : 12,
              rotate: `${i * 15}deg`,
              background:
                "linear-gradient(90deg, rgba(0,0,0,0) 0%, rgba(0,0,0,0) 40%, rgba(224,0,0,0.55) 70%, rgba(0,0,0,0) 100%)",
              scale: `${interpolate(frame, [0, 20], [0.3, 1.6], clamp)} 1`,
              opacity: interpolate(frame, [0, 4, 26], [0, 1, 0], clamp),
            }}
          />
        ))}
      </AbsoluteFill>
      {/* Shockwave rings */}
      {[0, 6].map((d) => (
        <AbsoluteFill
          key={d}
          style={{ justifyContent: "center", alignItems: "center" }}
        >
          <div
            style={{
              width: 300,
              height: 300,
              borderRadius: "50%",
              border: "14px solid #E00000",
              scale: `${interpolate(frame, [d, d + 22], [0.4, 6], {
                ...clamp,
                easing: Easing.out(Easing.cubic),
              })}`,
              opacity: interpolate(frame, [d, d + 22], [0.9, 0], clamp),
            }}
          />
        </AbsoluteFill>
      ))}
      {/* Corner shards */}
      <div
        style={{
          position: "absolute",
          left: -200,
          bottom: -260,
          width: 900,
          height: 420,
          backgroundColor: "#E00000",
          rotate: "-16deg",
          translate: `${interpolate(frame, [2, 12], [-900, 0], {
            ...clamp,
            easing: Easing.out(Easing.cubic),
          })}px 0px`,
        }}
      />
      <div
        style={{
          position: "absolute",
          right: -200,
          top: -260,
          width: 900,
          height: 420,
          backgroundColor: "#151515",
          rotate: "-16deg",
          translate: `${interpolate(frame, [2, 12], [900, 0], {
            ...clamp,
            easing: Easing.out(Easing.cubic),
          })}px 0px`,
        }}
      />
      <AbsoluteFill style={{ justifyContent: "center", alignItems: "center" }}>
        <div
          style={{
            position: "relative",
            width: 700,
            height: 700,
            marginTop: -60,
            overflow: "hidden",
            scale: `${3 - 2 * p}`,
            opacity: interpolate(frame, [0, 3], [0, 1], clamp),
            filter: `blur(${(1 - Math.min(p, 1)) * 16}px)`,
          }}
        >
          <Img
            src={staticFile("zns/logo.png")}
            style={{ width: 700, height: 700 }}
          />
          <div
            style={{
              position: "absolute",
              top: -200,
              width: 160,
              height: 1100,
              rotate: "20deg",
              background:
                "linear-gradient(90deg, rgba(255,255,255,0) 0%, rgba(255,255,255,0.9) 50%, rgba(255,255,255,0) 100%)",
              mixBlendMode: "overlay",
              left: interpolate(frame, [26, 50], [-300, 1000], {
                ...clamp,
                easing: Easing.inOut(Easing.cubic),
              }),
            }}
          />
        </div>
      </AbsoluteFill>
      <div
        style={{
          position: "absolute",
          left: 0,
          right: 0,
          bottom: 92,
          display: "flex",
          justifyContent: "center",
        }}
      >
        <div
          style={{
            backgroundColor: "#151515",
            paddingLeft: 40,
            paddingRight: 40,
            paddingTop: 16,
            paddingBottom: 16,
            fontFamily: bodyFont,
            fontWeight: 800,
            fontSize: 36,
            letterSpacing: 8,
            color: "#FFFFFF",
            clipPath: `inset(0 ${interpolate(frame, [18, 34], [100, 0], {
              ...clamp,
              easing: Easing.out(Easing.cubic),
            })}% 0 0)`,
          }}
        >
          MILTON KEYNES · WOBURN SANDS
        </div>
      </div>
    </Camera>
  );
};
