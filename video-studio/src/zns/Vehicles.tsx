import {
  AbsoluteFill,
  Easing,
  Interactive,
  interpolate,
  useCurrentFrame,
} from "remotion";
import { bodyFont, displayFont } from "./theme";

// Side-view silhouettes (viewBox 0 0 240 100); wheels drawn separately.
const bodies: Record<string, string> = {
  car: "M10 70 L14 56 Q20 50 40 48 L70 30 Q80 24 100 24 L150 24 Q165 24 178 34 L198 48 Q222 50 228 58 L230 70 Z",
  suv: "M10 70 L12 46 Q14 40 26 38 L52 16 Q56 12 66 12 L176 12 Q186 12 192 20 L208 38 Q226 40 228 50 L230 70 Z",
  van: "M10 70 L10 30 Q10 14 26 12 L170 10 Q182 10 192 20 L214 42 Q228 46 230 56 L230 70 Z",
};

const Vehicle: React.FC<{ kind: string }> = ({ kind }) => (
  <svg width={300} height={125} viewBox="0 0 240 100">
    <path d={bodies[kind]} fill="#FFFFFF" />
    {[60, 180].map((cx) => (
      <g key={cx}>
        <circle
          cx={cx}
          cy={72}
          r={20}
          fill="#151515"
          stroke="#FFFFFF"
          strokeWidth={4}
        />
        <circle cx={cx} cy={72} r={8} fill="#E00000" />
      </g>
    ))}
  </svg>
);

const items = [
  { kind: "car", label: "CARS" },
  { kind: "suv", label: "JEEPS & SUVs" },
  { kind: "van", label: "MINIVANS" },
];

export const Vehicles: React.FC = () => {
  const frame = useCurrentFrame();

  return (
    <AbsoluteFill
      name="Vehicles"
      style={{
        background: "linear-gradient(160deg, #1C1C1C 0%, #0A0A0A 100%)",
        alignItems: "center",
      }}
    >
      <Interactive.Div
        name="Heading"
        style={{
          marginTop: 130,
          fontFamily: displayFont,
          fontStyle: "italic",
          fontWeight: 900,
          fontSize: 130,
          color: "#FFFFFF",
          opacity: interpolate(frame, [0, 12], [0, 1], {
            extrapolateLeft: "clamp",
            extrapolateRight: "clamp",
          }),
        }}
      >
        TYRE CARE FOR <span style={{ color: "#E00000" }}>YOUR VEHICLE</span>
      </Interactive.Div>
      <div style={{ display: "flex", gap: 50, marginTop: 90 }}>
        {items.map((it, i) => {
          const start = 10 + i * 8;
          return (
            <div
              key={it.kind}
              style={{
                width: 500,
                height: 420,
                backgroundColor: "#1A1A1A",
                borderTop: "10px solid #E00000",
                borderRadius: 10,
                display: "flex",
                flexDirection: "column",
                alignItems: "center",
                justifyContent: "center",
                gap: 36,
                opacity: interpolate(frame, [start, start + 8], [0, 1], {
                  extrapolateLeft: "clamp",
                  extrapolateRight: "clamp",
                }),
                translate: `0px ${interpolate(
                  frame,
                  [start, start + 16],
                  [120, 0],
                  {
                    extrapolateLeft: "clamp",
                    extrapolateRight: "clamp",
                    easing: Easing.bezier(0.16, 1, 0.3, 1),
                  },
                )}px`,
              }}
            >
              <div
                style={{
                  translate: `${interpolate(
                    frame,
                    [start + 4, start + 22],
                    [-140, 0],
                    {
                      extrapolateLeft: "clamp",
                      extrapolateRight: "clamp",
                      easing: Easing.bezier(0.16, 1, 0.3, 1),
                    },
                  )}px 0px`,
                }}
              >
                <Vehicle kind={it.kind} />
              </div>
              <div
                style={{
                  fontFamily: bodyFont,
                  fontWeight: 800,
                  fontSize: 52,
                  letterSpacing: 3,
                  color: "#FFFFFF",
                }}
              >
                {it.label}
              </div>
            </div>
          );
        })}
      </div>
    </AbsoluteFill>
  );
};
