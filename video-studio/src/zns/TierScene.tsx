import {
  AbsoluteFill,
  Easing,
  interpolate,
  useCurrentFrame,
  useVideoConfig,
} from "remotion";
import { bodyFont, displayFont } from "./theme";

export type TierProps = {
  label: string;
  title: string;
  description: string;
  brands: string[];
};

const BrandTile: React.FC<{ name: string }> = ({ name }) => (
  <div
    style={{
      width: 440,
      height: 200,
      flexShrink: 0,
      borderRadius: 10,
      backgroundColor: "#FFFFFF",
      display: "flex",
      justifyContent: "center",
      alignItems: "center",
      fontFamily: displayFont,
      fontStyle: "italic",
      fontWeight: 800,
      fontSize: 76,
      letterSpacing: 1,
      color: "#0B1A3F",
      textTransform: "uppercase",
    }}
  >
    {name}
  </div>
);

// Brand tier panel inspired by the reference: slanted badge, headline,
// and two rows of brand tiles scrolling in opposite directions.
export const TierScene: React.FC<TierProps> = ({
  label,
  title,
  description,
  brands,
}) => {
  const frame = useCurrentFrame();
  const { fps, durationInFrames } = useVideoConfig();

  const half = Math.ceil(brands.length / 2);
  // Repeat each row so the marquee never runs out of tiles.
  const rowA = [...brands.slice(0, half), ...brands.slice(0, half)];
  const rowB = [...brands.slice(half), ...brands.slice(half)];

  const enter = interpolate(frame, [0, 0.7 * fps], [0, 1], {
    extrapolateLeft: "clamp",
    extrapolateRight: "clamp",
    easing: Easing.bezier(0.16, 1, 0.3, 1),
  });
  const drift = interpolate(frame, [0, durationInFrames], [0, 1]);

  return (
    <AbsoluteFill
      style={{
        background:
          "radial-gradient(ellipse at 20% 10%, #123A9C 0%, #0B1A3F 40%, #050B1F 85%)",
      }}
    >
      <AbsoluteFill
        style={{
          left: 100,
          right: 100,
          top: 90,
          bottom: 90,
          borderRadius: 16,
          border: "2px solid #1E2C55",
          backgroundColor: "rgba(9, 18, 45, 0.75)",
          overflow: "hidden",
        }}
      >
        <div
          style={{
            display: "flex",
            alignItems: "center",
            gap: 64,
            paddingLeft: 80,
            paddingTop: 70,
            height: 330,
            boxSizing: "border-box",
            opacity: enter,
            translate: `${(1 - enter) * -60}px 0px`,
          }}
        >
          <div style={{ display: "flex", flexDirection: "column" }}>
            <div
              style={{
                alignSelf: "flex-start",
                transform: "skewX(-12deg)",
                border: "2px solid #6E82B8",
                backgroundColor: "#16244D",
                paddingLeft: 22,
                paddingRight: 22,
                paddingTop: 6,
                paddingBottom: 6,
                fontFamily: bodyFont,
                fontWeight: 700,
                fontSize: 34,
                letterSpacing: 3,
                color: "#FFFFFF",
              }}
            >
              {label}
            </div>
            <div
              style={{
                marginTop: 18,
                fontFamily: displayFont,
                fontStyle: "italic",
                fontWeight: 800,
                fontSize: 150,
                lineHeight: 1,
                color: "#FFFFFF",
              }}
            >
              {title}
            </div>
          </div>
          <div
            style={{
              maxWidth: 640,
              fontFamily: bodyFont,
              fontWeight: 400,
              fontSize: 48,
              lineHeight: 1.3,
              color: "#C7D3F2",
            }}
          >
            {description}
          </div>
        </div>
        <div
          style={{
            height: 2,
            backgroundColor: "#1E2C55",
            marginTop: 20,
          }}
        />
        <div
          style={{
            display: "flex",
            flexDirection: "column",
            gap: 32,
            paddingTop: 64,
            opacity: interpolate(frame, [0.3 * fps, 1 * fps], [0, 1], {
              extrapolateLeft: "clamp",
              extrapolateRight: "clamp",
            }),
          }}
        >
          <div
            style={{
              display: "flex",
              gap: 32,
              translate: `${40 - drift * 560}px 0px`,
            }}
          >
            {rowA.map((b, i) => (
              <BrandTile key={`a-${i}`} name={b} />
            ))}
          </div>
          <div
            style={{
              display: "flex",
              gap: 32,
              translate: `${-560 + drift * 560}px 0px`,
            }}
          >
            {rowB.map((b, i) => (
              <BrandTile key={`b-${i}`} name={b} />
            ))}
          </div>
        </div>
      </AbsoluteFill>
    </AbsoluteFill>
  );
};
