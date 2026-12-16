import {
  AbsoluteFill,
  Easing,
  Interactive,
  interpolate,
  useCurrentFrame,
  useVideoConfig,
} from "remotion";
import { bodyFont, displayFont } from "./theme";
import { Tyre } from "./Tyre";

type CtaProps = { website: string };

// Closing frame: name, the two packages, website and button.
export const Cta: React.FC<CtaProps> = ({ website }) => {
  const frame = useCurrentFrame();
  const { fps } = useVideoConfig();

  return (
    <AbsoluteFill
      name="CTA background"
      style={{
        background:
          "radial-gradient(ellipse at 50% 45%, #123A9C 0%, #0B1A3F 45%, #050B1F 85%)",
        justifyContent: "center",
        alignItems: "center",
      }}
    >
      <Interactive.Div
        name="Background tyre"
        style={{
          position: "absolute",
          right: -260,
          bottom: -260,
          opacity: 0.18,
          rotate: interpolate(frame, [0, 5 * fps], ["0deg", "120deg"], {
            extrapolateLeft: "clamp",
            extrapolateRight: "clamp",
          }),
        }}
      >
        <Tyre size={820} />
      </Interactive.Div>
      <Interactive.Div
        name="Name"
        style={{
          fontFamily: displayFont,
          fontStyle: "italic",
          fontWeight: 800,
          fontSize: 200,
          lineHeight: 1,
          color: "#FFFFFF",
          scale: interpolate(frame, [0, 0.7 * fps], [0.85, 1], {
            extrapolateLeft: "clamp",
            extrapolateRight: "clamp",
            easing: Easing.spring({ damping: 200 }),
            output: "perceptual-scale",
          }),
          opacity: interpolate(frame, [0, 0.5 * fps], [0, 1], {
            extrapolateLeft: "clamp",
            extrapolateRight: "clamp",
          }),
        }}
      >
        ZNS <span style={{ color: "#2F6BFF" }}>TYRES</span>
      </Interactive.Div>
      <Interactive.Div
        name="Packages"
        style={{
          marginTop: 30,
          fontFamily: bodyFont,
          fontWeight: 600,
          fontSize: 52,
          letterSpacing: 2,
          color: "#C7D3F2",
          opacity: interpolate(frame, [0.4 * fps, 1 * fps], [0, 1], {
            extrapolateLeft: "clamp",
            extrapolateRight: "clamp",
          }),
        }}
      >
        Premium &amp; Mid-Range Tyres
      </Interactive.Div>
      <Interactive.Div
        name="Website button"
        style={{
          marginTop: 64,
          paddingTop: 26,
          paddingBottom: 26,
          paddingLeft: 64,
          paddingRight: 64,
          borderRadius: 8,
          backgroundColor: "#2F6BFF",
          fontFamily: bodyFont,
          fontWeight: 700,
          fontSize: 50,
          letterSpacing: 3,
          color: "#FFFFFF",
          scale: interpolate(frame, [0.8 * fps, 1.3 * fps], [0, 1], {
            extrapolateLeft: "clamp",
            extrapolateRight: "clamp",
            easing: Easing.spring({ damping: 200 }),
            output: "perceptual-scale",
          }),
        }}
      >
        {website.toUpperCase()} →
      </Interactive.Div>
    </AbsoluteFill>
  );
};
