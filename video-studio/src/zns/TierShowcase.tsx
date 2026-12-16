import {
  AbsoluteFill,
  Easing,
  Img,
  interpolate,
  staticFile,
  useCurrentFrame,
} from "remotion";
import { Camera, OutlineMarquee, Slam } from "./fx";
import { Brand, bodyFont, displayFont } from "./theme";

const clamp = { extrapolateLeft: "clamp", extrapolateRight: "clamp" } as const;

export type TierShowcaseProps = {
  label: string;
  title: string;
  description: string;
  brands: Brand[];
};

// Logo tile that slams in at `at` with a white hit-flash; matches the tick SFX.
const Tile: React.FC<{ brand: Brand; at: number }> = ({ brand, at }) => {
  const frame = useCurrentFrame();
  const p = interpolate(frame, [at, at + 6], [0, 1], {
    ...clamp,
    easing: Easing.out(Easing.back(2)),
  });
  return (
    <div
      style={{
        position: "relative",
        width: 390,
        height: 180,
        borderRadius: 12,
        backgroundColor: "#FFFFFF",
        boxShadow: "0 20px 50px rgba(0,0,0,0.55)",
        display: "flex",
        justifyContent: "center",
        alignItems: "center",
        overflow: "hidden",
        opacity: interpolate(frame, [at, at + 2], [0, 1], clamp),
        scale: `${1.7 - 0.7 * p}`,
        translate: `0px ${(1 - p) * -40}px`,
      }}
    >
      {brand.logo ? (
        <Img
          src={staticFile(`zns/brands/${brand.logo}`)}
          style={{ maxWidth: 300, maxHeight: 100, objectFit: "contain" }}
        />
      ) : (
        <div
          style={{
            fontFamily: displayFont,
            fontStyle: "italic",
            fontWeight: 900,
            fontSize: 72,
            color: "#151515",
            textTransform: "uppercase",
          }}
        >
          {brand.name}
        </div>
      )}
      <div
        style={{
          position: "absolute",
          inset: 0,
          backgroundColor: "#E00000",
          opacity: interpolate(frame, [at + 2, at + 8], [0.85, 0], clamp),
        }}
      />
    </div>
  );
};

// Brand tier: outlined marquee behind, badge + title slam, 4x2 logo grid
// slamming in one tile every 6 frames, then a light sweep across the grid.
export const TierShowcase: React.FC<TierShowcaseProps> = ({
  label,
  title,
  description,
  brands,
}) => {
  const frame = useCurrentFrame();

  return (
    <Camera punch={1.12} push={1.07}>
      <AbsoluteFill
        style={{
          backgroundColor: "#0E0E0E",
          backgroundImage:
            "radial-gradient(ellipse at 0% 0%, rgba(224,0,0,0.4) 0%, rgba(0,0,0,0) 50%), radial-gradient(ellipse at 100% 100%, rgba(224,0,0,0.25) 0%, rgba(0,0,0,0) 45%), repeating-linear-gradient(-60deg, rgba(255,255,255,0.03) 0px, rgba(255,255,255,0.03) 2px, rgba(0,0,0,0) 2px, rgba(0,0,0,0) 28px)",
        }}
      />
      <OutlineMarquee text={label} font={displayFont} top={-40} speed={6} />
      <div
        style={{
          position: "absolute",
          left: 135,
          right: 135,
          top: 120,
          display: "flex",
          alignItems: "flex-end",
          justifyContent: "space-between",
        }}
      >
        <div style={{ display: "flex", flexDirection: "column" }}>
          <Slam from={0.2}>
            <div
              style={{
                alignSelf: "flex-start",
                display: "inline-block",
                transform: "skewX(-14deg)",
                backgroundColor: "#E00000",
                paddingLeft: 26,
                paddingRight: 26,
                paddingTop: 6,
                paddingBottom: 6,
                fontFamily: bodyFont,
                fontWeight: 800,
                fontSize: 34,
                letterSpacing: 6,
                color: "#FFFFFF",
              }}
            >
              {label}
            </div>
          </Slam>
          <Slam
            at={3}
            from={1.8}
            style={{
              marginTop: 14,
              fontFamily: displayFont,
              fontStyle: "italic",
              fontWeight: 900,
              fontSize: 180,
              lineHeight: 0.92,
              color: "#FFFFFF",
              transformOrigin: "left center",
            }}
          >
            {title}
          </Slam>
        </div>
        <div
          style={{
            width: 520,
            paddingBottom: 22,
            borderLeft: "6px solid #E00000",
            paddingLeft: 28,
            fontFamily: bodyFont,
            fontWeight: 400,
            fontSize: 42,
            lineHeight: 1.3,
            color: "#D0D0D0",
            opacity: interpolate(frame, [10, 20], [0, 1], clamp),
            translate: `${interpolate(frame, [10, 22], [60, 0], {
              ...clamp,
              easing: Easing.out(Easing.cubic),
            })}px 0px`,
          }}
        >
          {description}
        </div>
      </div>
      <div
        style={{
          position: "absolute",
          left: 135,
          top: 540,
          width: 1650,
          display: "flex",
          flexWrap: "wrap",
          gap: 30,
        }}
      >
        {brands.slice(0, 8).map((b, i) => (
          <Tile key={b.name} brand={b} at={24 + i * 6} />
        ))}
        <div
          style={{
            position: "absolute",
            top: -100,
            width: 220,
            height: 600,
            rotate: "20deg",
            background:
              "linear-gradient(90deg, rgba(255,255,255,0) 0%, rgba(255,255,255,0.35) 50%, rgba(255,255,255,0) 100%)",
            left: interpolate(frame, [95, 135], [-400, 2000], {
              ...clamp,
              easing: Easing.inOut(Easing.cubic),
            }),
          }}
        />
      </div>
    </Camera>
  );
};
