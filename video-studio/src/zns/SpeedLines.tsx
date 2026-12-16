import { AbsoluteFill, random, useCurrentFrame } from "remotion";

// Horizontal motion streaks that race across the frame (right to left).
export const SpeedLines: React.FC<{
  count: number;
  color: string;
  seed: string;
  speed: number;
}> = ({ count, color, seed, speed }) => {
  const frame = useCurrentFrame();

  return (
    <AbsoluteFill style={{ overflow: "hidden", pointerEvents: "none" }}>
      {Array.from({ length: count }, (_, i) => {
        const y = random(`${seed}-y-${i}`) * 1080;
        const len = 200 + random(`${seed}-l-${i}`) * 700;
        const thick = 2 + random(`${seed}-t-${i}`) * 6;
        const v = speed * (0.6 + random(`${seed}-v-${i}`) * 0.9);
        const start = random(`${seed}-s-${i}`) * 2600;
        const x = 1920 + 200 - ((start + frame * v) % (2600 + len));
        return (
          <div
            key={i}
            style={{
              position: "absolute",
              left: x,
              top: y,
              width: len,
              height: thick,
              borderRadius: thick,
              background: `linear-gradient(90deg, ${color} 0%, rgba(0,0,0,0) 100%)`,
              opacity: 0.35 + random(`${seed}-o-${i}`) * 0.65,
            }}
          />
        );
      })}
    </AbsoluteFill>
  );
};
