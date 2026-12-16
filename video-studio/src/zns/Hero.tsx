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

// Opening: tyre rolls in from the left, ZNS TYRES name and tagline appear.
export const Hero: React.FC = () => {
  const frame = useCurrentFrame();
  const { fps } = useVideoConfig();

  return (
    <AbsoluteFill
      name="Hero background"
      style={{
        background:
          "radial-gradient(ellipse at 70% 50%, #123A9C 0%, #0B1A3F 45%, #050B1F 80%)",
        justifyContent: "center",
        alignItems: "center",
      }}
    >
      <Interactive.Div
        name="Tyre"
        style={{
          position: "absolute",
          left: 200,
          top: 270,
          translate: interpolate(
            frame,
            [0, 1.2 * fps],
            ["-900px 0px", "0px 0px"],
            {
              extrapolateLeft: "clamp",
              extrapolateRight: "clamp",
              easing: Easing.bezier(0.16, 1, 0.3, 1),
            },
          ),
          rotate: interpolate(
            frame,
            [0, 1.2 * fps, 4 * fps],
            ["-540deg", "0deg", "40deg"],
            {
              extrapolateLeft: "clamp",
              extrapolateRight: "clamp",
              easing: [Easing.bezier(0.16, 1, 0.3, 1), Easing.linear],
            },
          ),
        }}
      >
        <Tyre size={540} />
      </Interactive.Div>
      <Interactive.Div
        name="Brand block"
        style={{
          position: "absolute",
          left: 860,
          top: 340,
          display: "flex",
          flexDirection: "column",
          opacity: interpolate(frame, [0.8 * fps, 1.5 * fps], [0, 1], {
            extrapolateLeft: "clamp",
            extrapolateRight: "clamp",
            easing: Easing.bezier(0.16, 1, 0.3, 1),
          }),
          translate: interpolate(
            frame,
            [0.8 * fps, 1.5 * fps],
            ["80px 0px", "0px 0px"],
            {
              extrapolateLeft: "clamp",
              extrapolateRight: "clamp",
              easing: Easing.bezier(0.16, 1, 0.3, 1),
            },
          ),
        }}
      >
        <div
          style={{
            fontFamily: displayFont,
            fontStyle: "italic",
            fontWeight: 800,
            fontSize: 220,
            lineHeight: 0.9,
            color: "#FFFFFF",
            letterSpacing: 4,
          }}
        >
          ZNS <span style={{ color: "#2F6BFF" }}>TYRES</span>
        </div>
        <div
          style={{
            marginTop: 28,
            fontFamily: bodyFont,
            fontWeight: 600,
            fontSize: 48,
            color: "#C7D3F2",
          }}
        >
          Trusted brands. Expert fitting.
        </div>
      </Interactive.Div>
      <Interactive.Div
        name="Underline"
        style={{
          position: "absolute",
          left: 866,
          top: 664,
          width: 560,
          height: 8,
          backgroundColor: "#2F6BFF",
          transformOrigin: "left center",
          scale: interpolate(frame, [1.3 * fps, 2 * fps], ["0 1", "1 1"], {
            extrapolateLeft: "clamp",
            extrapolateRight: "clamp",
            easing: Easing.bezier(0.65, 0, 0.35, 1),
          }),
        }}
      />
    </AbsoluteFill>
  );
};
