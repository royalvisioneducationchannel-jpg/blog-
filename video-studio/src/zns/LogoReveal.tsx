import {
  AbsoluteFill,
  Easing,
  Img,
  Interactive,
  interpolate,
  staticFile,
  useCurrentFrame,
} from "remotion";
import { bodyFont } from "./theme";

// Client logo on a clean white stage with diagonal brand bands and a shine sweep.
export const LogoReveal: React.FC = () => {
  const frame = useCurrentFrame();

  return (
    <AbsoluteFill
      name="Logo stage"
      style={{
        background:
          "radial-gradient(circle at 50% 45%, #FFFFFF 0%, #E6E6E6 75%)",
        overflow: "hidden",
      }}
    >
      <Interactive.Div
        name="Charcoal band"
        style={{
          position: "absolute",
          right: -300,
          top: -380,
          width: 1100,
          height: 620,
          backgroundColor: "#151515",
          rotate: "-14deg",
          translate: interpolate(frame, [0, 18], ["900px 0px", "0px 0px"], {
            extrapolateLeft: "clamp",
            extrapolateRight: "clamp",
            easing: Easing.bezier(0.16, 1, 0.3, 1),
          }),
        }}
      />
      <Interactive.Div
        name="Red band"
        style={{
          position: "absolute",
          left: -300,
          bottom: -420,
          width: 1200,
          height: 620,
          backgroundColor: "#E00000",
          rotate: "-14deg",
          translate: interpolate(frame, [4, 22], ["-900px 0px", "0px 0px"], {
            extrapolateLeft: "clamp",
            extrapolateRight: "clamp",
            easing: Easing.bezier(0.16, 1, 0.3, 1),
          }),
        }}
      />
      <AbsoluteFill style={{ justifyContent: "center", alignItems: "center" }}>
        <Interactive.Div
          name="Logo"
          style={{
            position: "relative",
            width: 720,
            height: 720,
            overflow: "hidden",
            scale: interpolate(frame, [6, 30], [0.55, 1], {
              extrapolateLeft: "clamp",
              extrapolateRight: "clamp",
              easing: Easing.spring({ damping: 14 }),
              output: "perceptual-scale",
            }),
            opacity: interpolate(frame, [6, 16], [0, 1], {
              extrapolateLeft: "clamp",
              extrapolateRight: "clamp",
            }),
          }}
        >
          <Img
            src={staticFile("zns/logo.png")}
            style={{ width: 720, height: 720 }}
          />
          <div
            style={{
              position: "absolute",
              top: -100,
              width: 140,
              height: 1000,
              rotate: "20deg",
              background:
                "linear-gradient(90deg, rgba(255,255,255,0) 0%, rgba(255,255,255,0.85) 50%, rgba(255,255,255,0) 100%)",
              mixBlendMode: "soft-light",
              left: interpolate(frame, [40, 70], [-300, 900], {
                extrapolateLeft: "clamp",
                extrapolateRight: "clamp",
                easing: Easing.bezier(0.65, 0, 0.35, 1),
              }),
            }}
          />
        </Interactive.Div>
      </AbsoluteFill>
      <Interactive.Div
        name="Footer line"
        style={{
          position: "absolute",
          left: 330,
          right: 330,
          bottom: 60,
          paddingTop: 18,
          paddingBottom: 18,
          textAlign: "center",
          backgroundColor: "#151515",
          fontFamily: bodyFont,
          fontWeight: 600,
          fontSize: 34,
          letterSpacing: 6,
          color: "#FFFFFF",
          opacity: interpolate(frame, [30, 45], [0, 1], {
            extrapolateLeft: "clamp",
            extrapolateRight: "clamp",
          }),
        }}
      >
        TYRES · FITTING · PUNCTURE REPAIR · WHEEL ALIGNMENT
      </Interactive.Div>
    </AbsoluteFill>
  );
};
