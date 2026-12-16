import {
  AbsoluteFill,
  Easing,
  Img,
  interpolate,
  staticFile,
  useCurrentFrame,
  useVideoConfig,
} from "remotion";
import { Brand, bodyFont, displayFont } from "./theme";

export type BrandTierProps = {
  label: string;
  title: string;
  description: string;
  brands: Brand[];
};

const Tile: React.FC<{ brand: Brand; delay: number }> = ({ brand, delay }) => {
  const frame = useCurrentFrame();

  return (
    <div
      style={{
        width: 440,
        height: 200,
        flexShrink: 0,
        borderRadius: 12,
        backgroundColor: "#FFFFFF",
        boxShadow: "0 18px 40px rgba(0,0,0,0.45)",
        display: "flex",
        justifyContent: "center",
        alignItems: "center",
        scale: `${interpolate(frame, [delay, delay + 14], [0.4, 1], {
          extrapolateLeft: "clamp",
          extrapolateRight: "clamp",
          easing: Easing.spring({ damping: 12 }),
        })}`,
        opacity: interpolate(frame, [delay, delay + 6], [0, 1], {
          extrapolateLeft: "clamp",
          extrapolateRight: "clamp",
        }),
      }}
    >
      {brand.logo ? (
        <Img
          src={staticFile(`zns/brands/${brand.logo}`)}
          style={{ maxWidth: 340, maxHeight: 110, objectFit: "contain" }}
        />
      ) : (
        <div
          style={{
            fontFamily: displayFont,
            fontStyle: "italic",
            fontWeight: 900,
            fontSize: 78,
            color: "#151515",
            textTransform: "uppercase",
          }}
        >
          {brand.name}
        </div>
      )}
    </div>
  );
};

// Brand tier: red slanted badge, big heading, two rows of logo tiles that pop in and drift.
export const BrandTier: React.FC<BrandTierProps> = ({
  label,
  title,
  description,
  brands,
}) => {
  const frame = useCurrentFrame();
  const { durationInFrames } = useVideoConfig();

  const half = Math.ceil(brands.length / 2);
  const rowA = [...brands.slice(0, half), ...brands.slice(0, half)];
  const rowB = [...brands.slice(half), ...brands.slice(half)];
  const drift = interpolate(frame, [0, durationInFrames], [0, 1]);
  const enter = interpolate(frame, [0, 18], [0, 1], {
    extrapolateLeft: "clamp",
    extrapolateRight: "clamp",
    easing: Easing.bezier(0.16, 1, 0.3, 1),
  });

  return (
    <AbsoluteFill
      style={{
        backgroundColor: "#111111",
        backgroundImage:
          "radial-gradient(ellipse at 0% 0%, rgba(224,0,0,0.35) 0%, rgba(0,0,0,0) 45%), repeating-linear-gradient(-60deg, rgba(255,255,255,0.025) 0px, rgba(255,255,255,0.025) 2px, rgba(0,0,0,0) 2px, rgba(0,0,0,0) 26px)",
      }}
    >
      <div
        style={{
          position: "absolute",
          left: 120,
          top: 110,
          right: 120,
          display: "flex",
          alignItems: "flex-end",
          justifyContent: "space-between",
          opacity: enter,
          translate: `${(1 - enter) * -80}px 0px`,
        }}
      >
        <div style={{ display: "flex", flexDirection: "column" }}>
          <div
            style={{
              alignSelf: "flex-start",
              transform: "skewX(-14deg)",
              backgroundColor: "#E00000",
              paddingLeft: 26,
              paddingRight: 26,
              paddingTop: 6,
              paddingBottom: 6,
              fontFamily: bodyFont,
              fontWeight: 800,
              fontSize: 34,
              letterSpacing: 5,
              color: "#FFFFFF",
            }}
          >
            {label}
          </div>
          <div
            style={{
              marginTop: 16,
              fontFamily: displayFont,
              fontStyle: "italic",
              fontWeight: 900,
              fontSize: 170,
              lineHeight: 0.95,
              color: "#FFFFFF",
            }}
          >
            {title}
          </div>
        </div>
        <div
          style={{
            width: 560,
            paddingBottom: 18,
            borderLeft: "6px solid #E00000",
            paddingLeft: 30,
            fontFamily: bodyFont,
            fontWeight: 400,
            fontSize: 44,
            lineHeight: 1.3,
            color: "#CFCFCF",
          }}
        >
          {description}
        </div>
      </div>
      <div
        style={{
          position: "absolute",
          left: 0,
          right: 0,
          top: 470,
          display: "flex",
          flexDirection: "column",
          gap: 34,
        }}
      >
        <div
          style={{
            display: "flex",
            gap: 34,
            translate: `${120 - drift * 600}px 0px`,
          }}
        >
          {rowA.map((b, i) => (
            <Tile key={`a-${i}`} brand={b} delay={10 + (i % half) * 4} />
          ))}
        </div>
        <div
          style={{
            display: "flex",
            gap: 34,
            translate: `${-500 + drift * 600}px 0px`,
          }}
        >
          {rowB.map((b, i) => (
            <Tile key={`b-${i}`} brand={b} delay={18 + (i % half) * 4} />
          ))}
        </div>
      </div>
    </AbsoluteFill>
  );
};
