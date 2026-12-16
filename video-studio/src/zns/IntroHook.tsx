import {
  AbsoluteFill,
  Easing,
  interpolate,
  Sequence,
  useCurrentFrame,
} from "remotion";
import { Camera, Slam } from "./fx";
import { SpeedLines } from "./SpeedLines";
import { displayFont } from "./theme";
import { Tyre } from "./Tyre";

const Word: React.FC<{ text: string; color: string }> = ({ text, color }) => (
  <Camera punch={1.25}>
    <AbsoluteFill style={{ justifyContent: "center", alignItems: "center" }}>
      <Slam
        style={{
          fontFamily: displayFont,
          fontStyle: "italic",
          fontWeight: 900,
          fontSize: 300,
          lineHeight: 1,
          color,
          textShadow: "0 20px 60px rgba(0,0,0,0.6)",
        }}
      >
        {text}
      </Slam>
    </AbsoluteFill>
  </Camera>
);

// 0-4s: kinetic words on the beat over a spinning tyre, then the tyre
// rushes into the camera (zoom-through) into the logo drop.
export const IntroHook: React.FC = () => {
  const frame = useCurrentFrame();

  return (
    <AbsoluteFill style={{ backgroundColor: "#070707", overflow: "hidden" }}>
      <SpeedLines count={26} color="#E00000" seed="hook" speed={40} />
      <AbsoluteFill
        style={{
          justifyContent: "center",
          alignItems: "center",
          opacity: interpolate(frame, [0, 10, 85, 92], [0, 0.35, 0.35, 1], {
            extrapolateLeft: "clamp",
            extrapolateRight: "clamp",
          }),
          scale: `${interpolate(frame, [88, 120], [1, 9], {
            extrapolateLeft: "clamp",
            extrapolateRight: "clamp",
            easing: Easing.in(Easing.cubic),
          })}`,
          rotate: `${frame * -14}deg`,
        }}
      >
        <Tyre size={900} />
      </AbsoluteFill>
      <AbsoluteFill
        style={{
          background:
            "radial-gradient(circle at 50% 50%, rgba(224,0,0,0.25) 0%, rgba(0,0,0,0) 60%)",
          opacity: 0.6 + 0.4 * Math.sin(frame * 1.7),
        }}
      />
      <Sequence from={6} durationInFrames={16}>
        <Word text="YOUR" color="#FFFFFF" />
      </Sequence>
      <Sequence from={22} durationInFrames={16}>
        <Word text="ROAD" color="#FFFFFF" />
      </Sequence>
      <Sequence from={38} durationInFrames={16}>
        <Word text="SAFETY" color="#E00000" />
      </Sequence>
      <Sequence from={54} durationInFrames={16}>
        <Word text="IS OUR" color="#FFFFFF" />
      </Sequence>
      <Sequence from={70} durationInFrames={20}>
        <Word text="PRIORITY." color="#E00000" />
      </Sequence>
    </AbsoluteFill>
  );
};
