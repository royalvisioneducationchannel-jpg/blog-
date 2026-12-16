import {
  AbsoluteFill,
  Easing,
  Interactive,
  interpolate,
  useCurrentFrame,
  useVideoConfig,
} from "remotion";
import { fontFamily } from "../fonts";

// Brand intro: gold line opens, channel name rises in, tagline fades in.
export const Intro: React.FC = () => {
  const frame = useCurrentFrame();
  const { fps, durationInFrames } = useVideoConfig();

  return (
    <AbsoluteFill
      name="Intro background"
      style={{
        background:
          "radial-gradient(circle at 50% 40%, #1D3B7A 0%, #0B1A3A 70%)",
        justifyContent: "center",
        alignItems: "center",
        fontFamily,
      }}
    >
      <Interactive.Div
        name="Channel name"
        style={{
          color: "#FFFFFF",
          fontSize: 150,
          fontWeight: 800,
          letterSpacing: 12,
          opacity: interpolate(frame, [0.3 * fps, 1.2 * fps], [0, 1], {
            extrapolateLeft: "clamp",
            extrapolateRight: "clamp",
            easing: Easing.bezier(0.16, 1, 0.3, 1),
          }),
          translate: interpolate(
            frame,
            [0.3 * fps, 1.2 * fps],
            ["0px 60px", "0px 0px"],
            {
              extrapolateLeft: "clamp",
              extrapolateRight: "clamp",
              easing: Easing.bezier(0.16, 1, 0.3, 1),
            },
          ),
        }}
      >
        ROYAL VISION
      </Interactive.Div>
      <Interactive.Div
        name="Gold line"
        style={{
          height: 8,
          width: 720,
          borderRadius: 4,
          marginTop: 24,
          marginBottom: 32,
          backgroundColor: "#E8C468",
          scale: interpolate(frame, [0, 0.9 * fps], ["0 1", "1 1"], {
            extrapolateLeft: "clamp",
            extrapolateRight: "clamp",
            easing: Easing.bezier(0.65, 0, 0.35, 1),
          }),
        }}
      />
      <Interactive.Div
        name="Tagline"
        style={{
          color: "#E8C468",
          fontSize: 56,
          fontWeight: 600,
          letterSpacing: 20,
          opacity: interpolate(frame, [1.2 * fps, 2 * fps], [0, 1], {
            extrapolateLeft: "clamp",
            extrapolateRight: "clamp",
            easing: Easing.bezier(0.16, 1, 0.3, 1),
          }),
        }}
      >
        EDUCATION
      </Interactive.Div>
      <AbsoluteFill
        name="Fade out"
        style={{
          backgroundColor: "#0B1A3A",
          opacity: interpolate(
            frame,
            [durationInFrames - 15, durationInFrames],
            [0, 1],
            { extrapolateLeft: "clamp", extrapolateRight: "clamp" },
          ),
        }}
      />
    </AbsoluteFill>
  );
};
