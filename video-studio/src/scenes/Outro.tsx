import {
  AbsoluteFill,
  Easing,
  Interactive,
  interpolate,
  useCurrentFrame,
  useVideoConfig,
} from "remotion";
import { fontFamily } from "../fonts";

// End screen: thanks message + subscribe button with a soft pulse.
export const Outro: React.FC = () => {
  const frame = useCurrentFrame();
  const { fps, durationInFrames } = useVideoConfig();

  return (
    <AbsoluteFill
      name="Outro background"
      style={{
        background:
          "radial-gradient(circle at 50% 50%, #1D3B7A 0%, #0B1A3A 70%)",
        justifyContent: "center",
        alignItems: "center",
        fontFamily,
      }}
    >
      <Interactive.Div
        name="Thanks text"
        style={{
          color: "#FFFFFF",
          fontSize: 96,
          fontWeight: 800,
          opacity: interpolate(frame, [0, 0.8 * fps], [0, 1], {
            extrapolateLeft: "clamp",
            extrapolateRight: "clamp",
            easing: Easing.bezier(0.16, 1, 0.3, 1),
          }),
        }}
      >
        Dekhne ka shukriya!
      </Interactive.Div>
      <Interactive.Div
        name="Subscribe button"
        style={{
          marginTop: 56,
          paddingTop: 28,
          paddingBottom: 28,
          paddingLeft: 72,
          paddingRight: 72,
          borderRadius: 999,
          backgroundColor: "#E8C468",
          color: "#0B1A3A",
          fontSize: 56,
          fontWeight: 800,
          letterSpacing: 4,
          scale: interpolate(
            frame,
            [0.6 * fps, 1.2 * fps, 2 * fps, 2.4 * fps, 2.8 * fps],
            [0, 1, 1, 1.08, 1],
            {
              extrapolateLeft: "clamp",
              extrapolateRight: "clamp",
              easing: Easing.spring({ damping: 200 }),
              output: "perceptual-scale",
            },
          ),
        }}
      >
        SUBSCRIBE
      </Interactive.Div>
      <Interactive.Div
        name="Channel handle"
        style={{
          marginTop: 40,
          color: "#C9D3EA",
          fontSize: 44,
          fontWeight: 400,
          opacity: interpolate(frame, [1.4 * fps, 2.2 * fps], [0, 1], {
            extrapolateLeft: "clamp",
            extrapolateRight: "clamp",
          }),
        }}
      >
        Royal Vision Education
      </Interactive.Div>
      <AbsoluteFill
        name="Fade to black"
        style={{
          backgroundColor: "#000000",
          opacity: interpolate(
            frame,
            [durationInFrames - 20, durationInFrames],
            [0, 1],
            { extrapolateLeft: "clamp", extrapolateRight: "clamp" },
          ),
        }}
      />
    </AbsoluteFill>
  );
};
