import {
  AbsoluteFill,
  Easing,
  Interactive,
  interpolate,
  useCurrentFrame,
  useVideoConfig,
} from "remotion";
import { SpeedLines } from "./SpeedLines";
import { bodyFont, displayFont } from "./theme";
import { Tyre } from "./Tyre";

// 3s hook: streaks, a tyre rolling in, and the two-line slogan.
export const Opening: React.FC = () => {
  const frame = useCurrentFrame();
  const { durationInFrames } = useVideoConfig();

  return (
    <AbsoluteFill
      name="Opening background"
      style={{
        background:
          "radial-gradient(ellipse at 30% 55%, #2A0707 0%, #0A0A0A 60%)",
      }}
    >
      <SpeedLines count={34} color="#E00000" seed="open" speed={70} />
      <Interactive.Div
        name="Tyre"
        style={{
          position: "absolute",
          left: 150,
          top: 250,
          translate: interpolate(frame, [0, 28], ["1700px 0px", "0px 0px"], {
            extrapolateLeft: "clamp",
            extrapolateRight: "clamp",
            easing: Easing.bezier(0.16, 1, 0.3, 1),
          }),
          rotate: interpolate(
            frame,
            [0, 28, 90],
            ["-900deg", "0deg", "-25deg"],
            {
              extrapolateLeft: "clamp",
              extrapolateRight: "clamp",
              easing: [Easing.bezier(0.16, 1, 0.3, 1), Easing.linear],
            },
          ),
        }}
      >
        <Tyre size={580} />
      </Interactive.Div>
      <Interactive.Div
        name="Line 1"
        style={{
          position: "absolute",
          left: 840,
          top: 300,
          fontFamily: displayFont,
          fontStyle: "italic",
          fontWeight: 900,
          fontSize: 165,
          whiteSpace: "nowrap",
          lineHeight: 1,
          color: "#FFFFFF",
          opacity: interpolate(frame, [18, 30], [0, 1], {
            extrapolateLeft: "clamp",
            extrapolateRight: "clamp",
          }),
          translate: interpolate(frame, [18, 34], ["0px 80px", "0px 0px"], {
            extrapolateLeft: "clamp",
            extrapolateRight: "clamp",
            easing: Easing.bezier(0.16, 1, 0.3, 1),
          }),
        }}
      >
        QUALITY TYRES.
      </Interactive.Div>
      <Interactive.Div
        name="Line 2"
        style={{
          position: "absolute",
          left: 840,
          top: 480,
          fontFamily: displayFont,
          fontStyle: "italic",
          fontWeight: 900,
          fontSize: 132,
          whiteSpace: "nowrap",
          lineHeight: 1,
          color: "#E00000",
          opacity: interpolate(frame, [32, 44], [0, 1], {
            extrapolateLeft: "clamp",
            extrapolateRight: "clamp",
          }),
          translate: interpolate(frame, [32, 48], ["0px 80px", "0px 0px"], {
            extrapolateLeft: "clamp",
            extrapolateRight: "clamp",
            easing: Easing.bezier(0.16, 1, 0.3, 1),
          }),
        }}
      >
        RELIABLE SERVICE.
      </Interactive.Div>
      <Interactive.Div
        name="Location"
        style={{
          position: "absolute",
          left: 850,
          top: 650,
          fontFamily: bodyFont,
          fontWeight: 600,
          fontSize: 44,
          letterSpacing: 6,
          color: "#BDBDBD",
          opacity: interpolate(frame, [46, 58], [0, 1], {
            extrapolateLeft: "clamp",
            extrapolateRight: "clamp",
          }),
        }}
      >
        MILTON KEYNES · WOBURN SANDS
      </Interactive.Div>
      <Interactive.Div
        name="Red slash"
        style={{
          position: "absolute",
          top: -200,
          left: 0,
          width: 900,
          height: 1500,
          backgroundColor: "#E00000",
          rotate: "18deg",
          translate: interpolate(
            frame,
            [durationInFrames - 14, durationInFrames],
            ["-1400px 0px", "2600px 0px"],
            {
              extrapolateLeft: "clamp",
              extrapolateRight: "clamp",
              easing: Easing.bezier(0.65, 0, 0.35, 1),
            },
          ),
        }}
      />
    </AbsoluteFill>
  );
};
