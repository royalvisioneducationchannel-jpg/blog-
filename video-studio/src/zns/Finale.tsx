import {
  AbsoluteFill,
  Easing,
  Img,
  interpolate,
  Sequence,
  staticFile,
  useCurrentFrame,
} from "remotion";
import { Camera, Flash, Slam } from "./fx";
import { SpeedLines } from "./SpeedLines";
import { bodyFont, displayFont } from "./theme";

const clamp = { extrapolateLeft: "clamp", extrapolateRight: "clamp" } as const;

type FinaleProps = { phone: string; website: string; address: string };

// End card: logo slam on white, CTA stack on a charcoal diagonal panel,
// final sting at frame 135 (flash + logo pulse).
export const Finale: React.FC<FinaleProps> = ({ phone, website, address }) => {
  const frame = useCurrentFrame();
  const pulse = interpolate(frame, [135, 139, 150], [1, 1.08, 1], clamp);

  return (
    <Camera punch={1.1} shake={20} push={1.04}>
      <AbsoluteFill style={{ backgroundColor: "#FFFFFF" }} />
      <AbsoluteFill
        style={{
          clipPath: "polygon(47% 0, 100% 0, 100% 100%, 39% 100%)",
          backgroundColor: "#151515",
          translate: `${interpolate(frame, [0, 10], [1300, 0], {
            ...clamp,
            easing: Easing.out(Easing.cubic),
          })}px 0px`,
        }}
      >
        <SpeedLines count={16} color="#E00000" seed="fin" speed={22} />
      </AbsoluteFill>
      <div
        style={{
          position: "absolute",
          left: 70,
          top: 210,
          scale: `${pulse}`,
        }}
      >
        <Slam from={2.4}>
          <Img
            src={staticFile("zns/logo.png")}
            style={{ width: 660, height: 660 }}
          />
        </Slam>
      </div>
      <div
        style={{
          position: "absolute",
          left: 975,
          top: 220,
          width: 860,
          display: "flex",
          flexDirection: "column",
          alignItems: "flex-start",
        }}
      >
        <Slam
          at={8}
          from={1.6}
          style={{
            fontFamily: displayFont,
            fontStyle: "italic",
            fontWeight: 900,
            fontSize: 120,
            lineHeight: 0.92,
            color: "#FFFFFF",
            transformOrigin: "left center",
          }}
        >
          BOOK YOUR TYRES <span style={{ color: "#E00000" }}>TODAY.</span>
        </Slam>
        <Slam
          at={20}
          from={0.2}
          style={{ marginTop: 50, transformOrigin: "left center" }}
        >
          <div
            style={{
              transform: "skewX(-10deg)",
              backgroundColor: "#E00000",
              paddingLeft: 40,
              paddingRight: 40,
              paddingTop: 16,
              paddingBottom: 16,
              fontFamily: bodyFont,
              fontWeight: 800,
              fontSize: 62,
              color: "#FFFFFF",
              boxShadow: "0 0 60px rgba(224,0,0,0.55)",
            }}
          >
            CALL {phone}
          </div>
        </Slam>
        <div
          style={{
            marginTop: 40,
            fontFamily: bodyFont,
            fontWeight: 800,
            fontSize: 56,
            letterSpacing: 1,
            color: "#FFFFFF",
            clipPath: `inset(0 ${interpolate(frame, [30, 44], [100, 0], clamp)}% 0 0)`,
          }}
        >
          {website}
        </div>
        <div
          style={{
            marginTop: 16,
            fontFamily: bodyFont,
            fontWeight: 400,
            fontSize: 34,
            lineHeight: 1.35,
            color: "#BDBDBD",
            opacity: interpolate(frame, [42, 54], [0, 1], clamp),
          }}
        >
          {address}
        </div>
      </div>
      <Sequence from={135} durationInFrames={15}>
        <Flash length={8} />
      </Sequence>
    </Camera>
  );
};
