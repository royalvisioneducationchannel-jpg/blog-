import {
  Easing,
  Interactive,
  interpolate,
  useCurrentFrame,
  useVideoConfig,
} from "remotion";
import { fontFamily } from "../fonts";

type LowerThirdProps = {
  name: string;
  role: string;
};

// Name strip in the bottom-left corner. Slides in, holds, slides out.
export const LowerThird: React.FC<LowerThirdProps> = ({ name, role }) => {
  const frame = useCurrentFrame();
  const { fps, durationInFrames } = useVideoConfig();

  return (
    <Interactive.Div
      name="Lower third"
      style={{
        position: "absolute",
        left: 120,
        bottom: 130,
        display: "flex",
        flexDirection: "column",
        paddingTop: 22,
        paddingBottom: 22,
        paddingLeft: 36,
        paddingRight: 48,
        borderLeft: "10px solid #E8C468",
        backgroundColor: "rgba(11, 26, 58, 0.88)",
        fontFamily,
        opacity: interpolate(
          frame,
          [0, 0.5 * fps, durationInFrames - 15, durationInFrames],
          [0, 1, 1, 0],
          { extrapolateLeft: "clamp", extrapolateRight: "clamp" },
        ),
        translate: interpolate(
          frame,
          [0, 0.6 * fps],
          ["-60px 0px", "0px 0px"],
          {
            extrapolateLeft: "clamp",
            extrapolateRight: "clamp",
            easing: Easing.bezier(0.16, 1, 0.3, 1),
          },
        ),
      }}
    >
      <div style={{ color: "#FFFFFF", fontSize: 52, fontWeight: 600 }}>
        {name}
      </div>
      <div style={{ color: "#E8C468", fontSize: 34, fontWeight: 400 }}>
        {role}
      </div>
    </Interactive.Div>
  );
};
