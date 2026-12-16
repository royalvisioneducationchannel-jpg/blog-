import {
  AbsoluteFill,
  Easing,
  interpolate,
  random,
  useCurrentFrame,
  useVideoConfig,
} from "remotion";

const clamp = {
  extrapolateLeft: "clamp",
  extrapolateRight: "clamp",
} as const;

// Punch-in zoom on the cut, optional decaying shake, then a slow push-in.
export const Camera: React.FC<{
  children: React.ReactNode;
  punch?: number;
  shake?: number;
  push?: number;
}> = ({ children, punch = 1.18, shake = 0, push = 1.06 }) => {
  const frame = useCurrentFrame();
  const { durationInFrames } = useVideoConfig();
  const zoom =
    interpolate(frame, [0, 8], [punch, 1], {
      ...clamp,
      easing: Easing.out(Easing.cubic),
    }) * interpolate(frame, [8, durationInFrames], [1, push], clamp);
  const amp = shake * Math.max(0, 1 - frame / 14);
  const dx = (random(`sx-${frame}`) - 0.5) * 2 * amp;
  const dy = (random(`sy-${frame}`) - 0.5) * 2 * amp;

  return (
    <AbsoluteFill
      style={{
        scale: `${zoom}`,
        translate: `${dx}px ${dy}px`,
        overflow: "hidden",
      }}
    >
      {children}
    </AbsoluteFill>
  );
};

// White flash that fades out over a few frames.
export const Flash: React.FC<{ color?: string; length?: number }> = ({
  color = "#FFFFFF",
  length = 7,
}) => {
  const frame = useCurrentFrame();
  return (
    <AbsoluteFill
      style={{
        backgroundColor: color,
        opacity: interpolate(frame, [0, length], [0.95, 0], clamp),
        pointerEvents: "none",
      }}
    />
  );
};

// Diagonal brand-colour stripes sweep across; fully covers the frame at frame 10.
export const StripeWipe: React.FC = () => {
  const frame = useCurrentFrame();
  const colors = [
    "#E00000",
    "#151515",
    "#B80000",
    "#0A0A0A",
    "#E00000",
    "#151515",
  ];

  return (
    <AbsoluteFill style={{ overflow: "hidden", pointerEvents: "none" }}>
      <div
        style={{
          position: "absolute",
          left: -700,
          top: -700,
          width: 3320,
          height: 2480,
          rotate: "-20deg",
          display: "flex",
          flexDirection: "column",
        }}
      >
        {colors.map((c, i) => {
          const x = interpolate(
            frame,
            [i, 9, 11, 20 - (colors.length - 1 - i)],
            [-3400, 0, 0, 3400],
            { ...clamp, easing: Easing.inOut(Easing.cubic) },
          );
          return (
            <div
              key={i}
              style={{
                flex: 1,
                backgroundColor: c,
                translate: `${x}px 0px`,
              }}
            />
          );
        })}
      </div>
    </AbsoluteFill>
  );
};

// Film grain + vignette on top of everything for a polished, cinematic finish.
export const Finish: React.FC = () => {
  const frame = useCurrentFrame();
  return (
    <AbsoluteFill style={{ pointerEvents: "none" }}>
      <AbsoluteFill
        style={{
          background:
            "radial-gradient(ellipse at 50% 50%, rgba(0,0,0,0) 55%, rgba(0,0,0,0.55) 100%)",
        }}
      />
      <svg
        width="1920"
        height="1080"
        style={{ position: "absolute", opacity: 0.07 }}
      >
        <filter id="grain">
          <feTurbulence
            type="fractalNoise"
            baseFrequency="0.9"
            numOctaves="2"
            seed={frame % 12}
          />
        </filter>
        <rect width="100%" height="100%" filter="url(#grain)" />
      </svg>
    </AbsoluteFill>
  );
};

// Text that slams in: big + blurred -> sharp, starting at `at` frames.
export const Slam: React.FC<{
  at?: number;
  from?: number;
  children: React.ReactNode;
  style?: React.CSSProperties;
}> = ({ at = 0, from = 2.2, children, style }) => {
  const frame = useCurrentFrame();
  const p = interpolate(frame, [at, at + 7], [0, 1], {
    ...clamp,
    easing: Easing.out(Easing.cubic),
  });
  return (
    <div
      style={{
        ...style,
        opacity: interpolate(frame, [at, at + 3], [0, 1], clamp),
        scale: `${from + (1 - from) * p}`,
        filter: `blur(${(1 - p) * 18}px)`,
      }}
    >
      {children}
    </div>
  );
};

// Huge outlined word scrolling slowly behind content.
export const OutlineMarquee: React.FC<{
  text: string;
  font: string;
  top: number;
  speed: number;
}> = ({ text, font, top, speed }) => {
  const frame = useCurrentFrame();
  return (
    <div
      style={{
        position: "absolute",
        top,
        left: 0,
        whiteSpace: "nowrap",
        fontFamily: font,
        fontStyle: "italic",
        fontWeight: 900,
        fontSize: 420,
        lineHeight: 1,
        color: "transparent",
        WebkitTextStroke: "3px rgba(255,255,255,0.09)",
        translate: `${-200 - frame * speed}px 0px`,
      }}
    >
      {`${text} · ${text} · ${text} · ${text}`}
    </div>
  );
};
