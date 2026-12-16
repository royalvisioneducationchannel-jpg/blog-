import {
  AbsoluteFill,
  Easing,
  interpolate,
  random,
  useCurrentFrame,
} from "remotion";

// After Effects-style motion building blocks for the BS Alliance video.

const clamp = { extrapolateLeft: "clamp", extrapolateRight: "clamp" } as const;

// Back-out overshoot easing (like an AE "overshoot" expression).
export const overshoot = Easing.bezier(0.34, 1.56, 0.64, 1);

// Chromatic RGB split on text for a few frames after `at`.
export const rgbShadow = (frame: number, at: number, len = 5, amp = 14) => {
  const k = interpolate(frame, [at, at + len], [1, 0], clamp);
  if (k <= 0) return "none";
  const j = (random(`g${frame}`) - 0.5) * amp * 2 * k;
  return `${-amp * k + j}px 0px 0px rgba(255,0,64,0.85), ${amp * k - j}px 0px 0px rgba(0,229,255,0.85)`;
};

// Whip-pan: slides in from the side with stretch + blur (fake motion blur).
export const WhipIn: React.FC<{
  children: React.ReactNode;
  dir?: 1 | -1;
  len?: number;
}> = ({ children, dir = 1, len = 7 }) => {
  const frame = useCurrentFrame();
  const p = interpolate(frame, [0, len], [1, 0], {
    ...clamp,
    easing: Easing.out(Easing.cubic),
  });
  return (
    <AbsoluteFill
      style={{
        translate: `${dir * p * 1920}px 0px`,
        scale: `${1 + p * 0.35} 1`,
        filter: p > 0.01 ? `blur(${p * 30}px)` : undefined,
      }}
    >
      {children}
    </AbsoluteFill>
  );
};

// Letters fly up one by one with a 3D tilt and blur (words never break).
export const LetterStagger: React.FC<{
  text: string;
  at?: number;
  step?: number;
  style?: React.CSSProperties;
}> = ({ text, at = 0, step = 1.5, style }) => {
  const frame = useCurrentFrame();
  let n = 0;
  return (
    <div
      style={{
        ...style,
        display: "flex",
        flexWrap: "wrap",
        columnGap: "0.28em",
        perspective: 800,
      }}
    >
      {text.split(" ").map((word, wi) => (
        <span key={wi} style={{ display: "inline-flex", whiteSpace: "nowrap" }}>
          {word.split("").map((ch, ci) => {
            const start = at + n++ * step;
            const p = interpolate(frame, [start, start + 10], [0, 1], {
              ...clamp,
              easing: overshoot,
            });
            return (
              <span
                key={ci}
                style={{
                  display: "inline-block",
                  opacity: Math.min(1, p * 2),
                  translate: `0px ${(1 - p) * 90}px`,
                  rotate: `x ${(1 - p) * -80}deg`,
                  filter:
                    p < 0.98
                      ? `blur(${(1 - Math.min(p, 1)) * 10}px)`
                      : undefined,
                }}
              >
                {ch}
              </span>
            );
          })}
        </span>
      ))}
    </div>
  );
};

// Text rises from behind an invisible mask line.
export const MaskUp: React.FC<{
  children: React.ReactNode;
  at?: number;
  len?: number;
  style?: React.CSSProperties;
}> = ({ children, at = 0, len = 10, style }) => {
  const frame = useCurrentFrame();
  const p = interpolate(frame, [at, at + len], [1, 0], {
    ...clamp,
    easing: Easing.out(Easing.cubic),
  });
  return (
    <div style={{ overflow: "hidden", ...style }}>
      <div style={{ translate: `0px ${p * 110}%` }}>{children}</div>
    </div>
  );
};

// Shape-layer burst: filled circle wipe, expanding ring, radiating lines.
export const CircleBurst: React.FC<{
  color: string;
  ring?: string;
  x?: number;
  y?: number;
  at?: number;
}> = ({ color, ring = "#FFFFFF", x = 960, y = 540, at = 0 }) => {
  const frame = useCurrentFrame() - at;
  if (frame < 0) return null;
  const outer = interpolate(frame, [0, 12], [0, 2300], {
    ...clamp,
    easing: Easing.out(Easing.cubic),
  });
  const inner = interpolate(frame, [6, 20], [0, 2400], {
    ...clamp,
    easing: Easing.out(Easing.cubic),
  });
  const ringR = interpolate(frame, [8, 34], [200, 1500], {
    ...clamp,
    easing: Easing.out(Easing.cubic),
  });
  const lines = interpolate(frame, [8, 26], [0, 1], {
    ...clamp,
    easing: Easing.out(Easing.cubic),
  });
  return (
    <AbsoluteFill style={{ pointerEvents: "none" }}>
      <svg width="1920" height="1080" style={{ position: "absolute" }}>
        {inner < 2400 ? (
          <path
            fillRule="evenodd"
            fill={color}
            d={`M ${x - outer / 2} ${y} a ${outer / 2} ${outer / 2} 0 1 0 ${outer} 0 a ${outer / 2} ${outer / 2} 0 1 0 ${-outer} 0 Z M ${x - inner / 2} ${y} a ${inner / 2} ${inner / 2} 0 1 0 ${inner} 0 a ${inner / 2} ${inner / 2} 0 1 0 ${-inner} 0 Z`}
          />
        ) : null}
        <circle
          cx={x}
          cy={y}
          r={ringR / 2}
          fill="none"
          stroke={ring}
          strokeWidth={interpolate(frame, [8, 34], [16, 0], clamp)}
        />
        {Array.from({ length: 14 }).map((_, i) => {
          const a = (i / 14) * Math.PI * 2;
          const r1 = 200 + lines * 380;
          const r2 = 200 + Math.min(1, lines * 1.6) * 620;
          return (
            <line
              key={i}
              x1={x + Math.cos(a) * r1}
              y1={y + Math.sin(a) * r1}
              x2={x + Math.cos(a) * r2}
              y2={y + Math.sin(a) * r2}
              stroke={i % 2 ? ring : color}
              strokeWidth={8}
              strokeLinecap="round"
              opacity={lines < 1 ? 1 : 0}
            />
          );
        })}
      </svg>
    </AbsoluteFill>
  );
};

// Anamorphic light streak sweeping across.
export const LightStreak: React.FC<{
  at?: number;
  y?: number;
  color?: string;
  len?: number;
}> = ({ at = 0, y = 540, color = "#FFFFFF", len = 16 }) => {
  const frame = useCurrentFrame();
  const x = interpolate(frame, [at, at + len], [-900, 2400], clamp);
  const o = interpolate(
    frame,
    [at, at + 3, at + len - 3, at + len],
    [0, 1, 1, 0],
    clamp,
  );
  return (
    <AbsoluteFill style={{ pointerEvents: "none", mixBlendMode: "screen" }}>
      <div
        style={{
          position: "absolute",
          left: x - 700,
          top: y - 3,
          width: 1400,
          height: 6,
          opacity: o,
          background: `linear-gradient(90deg, rgba(0,0,0,0), ${color}, rgba(0,0,0,0))`,
          boxShadow: `0 0 40px 12px ${color}88`,
        }}
      />
      <div
        style={{
          position: "absolute",
          left: x - 160,
          top: y - 160,
          width: 320,
          height: 320,
          opacity: o * 0.8,
          borderRadius: "50%",
          background: `radial-gradient(circle, ${color} 0%, ${color}55 25%, rgba(0,0,0,0) 65%)`,
        }}
      />
    </AbsoluteFill>
  );
};

// Floating sparks drifting upward.
export const Particles: React.FC<{
  color: string;
  count?: number;
  seed?: string;
}> = ({ color, count = 40, seed = "p" }) => {
  const frame = useCurrentFrame();
  return (
    <AbsoluteFill style={{ pointerEvents: "none" }}>
      {Array.from({ length: count }).map((_, i) => {
        const x0 = random(`${seed}x${i}`) * 1920;
        const speed = 1 + random(`${seed}s${i}`) * 3;
        const size = 3 + random(`${seed}z${i}`) * 7;
        const y =
          (((random(`${seed}y${i}`) * 1200 - frame * speed) % 1200) + 1200) %
          1200;
        const tw = 0.4 + 0.6 * Math.abs(Math.sin(frame / 8 + i));
        return (
          <div
            key={i}
            style={{
              position: "absolute",
              left: x0 + Math.sin(frame / 20 + i) * 20,
              top: y - 60,
              width: size,
              height: size,
              borderRadius: "50%",
              backgroundColor: color,
              boxShadow: `0 0 ${size * 2}px ${color}`,
              opacity: tw * 0.8,
            }}
          />
        );
      })}
    </AbsoluteFill>
  );
};

// Moving diagonal stripes (kinetic background texture).
export const MovingStripes: React.FC<{ color: string; speed?: number }> = ({
  color,
  speed = 3,
}) => {
  const frame = useCurrentFrame();
  return (
    <AbsoluteFill
      style={{
        backgroundImage: `repeating-linear-gradient(-55deg, ${color} 0px, ${color} 18px, rgba(0,0,0,0) 18px, rgba(0,0,0,0) 70px)`,
        backgroundPosition: `${frame * speed}px 0px`,
      }}
    />
  );
};

// Horizontal line that draws from the left.
export const DrawLine: React.FC<{
  at?: number;
  len?: number;
  width: number;
  color: string;
  thickness?: number;
}> = ({ at = 0, len = 12, width, color, thickness = 4 }) => {
  const frame = useCurrentFrame();
  const p = interpolate(frame, [at, at + len], [0, 1], {
    ...clamp,
    easing: Easing.inOut(Easing.cubic),
  });
  return (
    <div
      style={{ width: width * p, height: thickness, backgroundColor: color }}
    />
  );
};
