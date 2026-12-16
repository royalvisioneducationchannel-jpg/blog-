import {
  AbsoluteFill,
  Easing,
  Interactive,
  interpolate,
  useCurrentFrame,
  useVideoConfig,
} from "remotion";
import { fontFamily } from "../fonts";

export type TitleCardProps = {
  title: string;
  subtitle: string;
};

// Topic title card. Edit title/subtitle from the Studio "Props" panel.
export const TitleCard: React.FC<TitleCardProps> = ({ title, subtitle }) => {
  const frame = useCurrentFrame();
  const { fps } = useVideoConfig();

  return (
    <AbsoluteFill
      name="Title background"
      style={{
        backgroundColor: "#0B1A3A",
        justifyContent: "center",
        paddingLeft: 160,
        paddingRight: 160,
        fontFamily,
      }}
    >
      <Interactive.Div
        name="Accent bar"
        style={{
          width: 140,
          height: 10,
          borderRadius: 5,
          marginBottom: 40,
          backgroundColor: "#E8C468",
          scale: interpolate(frame, [0, 0.6 * fps], ["0 1", "1 1"], {
            extrapolateLeft: "clamp",
            extrapolateRight: "clamp",
            easing: Easing.bezier(0.65, 0, 0.35, 1),
          }),
        }}
      />
      <Interactive.Div
        name="Title"
        style={{
          color: "#FFFFFF",
          fontSize: 120,
          fontWeight: 800,
          lineHeight: 1.1,
          opacity: interpolate(frame, [0.2 * fps, 1 * fps], [0, 1], {
            extrapolateLeft: "clamp",
            extrapolateRight: "clamp",
            easing: Easing.bezier(0.16, 1, 0.3, 1),
          }),
          translate: interpolate(
            frame,
            [0.2 * fps, 1 * fps],
            ["-80px 0px", "0px 0px"],
            {
              extrapolateLeft: "clamp",
              extrapolateRight: "clamp",
              easing: Easing.bezier(0.16, 1, 0.3, 1),
            },
          ),
        }}
      >
        {title}
      </Interactive.Div>
      <Interactive.Div
        name="Subtitle"
        style={{
          color: "#C9D3EA",
          fontSize: 56,
          fontWeight: 400,
          marginTop: 28,
          opacity: interpolate(frame, [0.8 * fps, 1.6 * fps], [0, 1], {
            extrapolateLeft: "clamp",
            extrapolateRight: "clamp",
            easing: Easing.bezier(0.16, 1, 0.3, 1),
          }),
        }}
      >
        {subtitle}
      </Interactive.Div>
    </AbsoluteFill>
  );
};
