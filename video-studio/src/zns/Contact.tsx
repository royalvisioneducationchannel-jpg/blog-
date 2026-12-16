import {
  AbsoluteFill,
  Easing,
  Img,
  Interactive,
  interpolate,
  staticFile,
  useCurrentFrame,
} from "remotion";
import { SpeedLines } from "./SpeedLines";
import { bodyFont, displayFont } from "./theme";

type ContactProps = { phone: string; website: string; address: string };

// End card: logo on white, call-to-action on a charcoal diagonal panel.
export const Contact: React.FC<ContactProps> = ({
  phone,
  website,
  address,
}) => {
  const frame = useCurrentFrame();

  return (
    <AbsoluteFill name="Contact" style={{ backgroundColor: "#FFFFFF" }}>
      <AbsoluteFill
        style={{
          clipPath: "polygon(46% 0, 100% 0, 100% 100%, 38% 100%)",
          backgroundColor: "#151515",
          translate: `${interpolate(frame, [0, 16], [1200, 0], {
            extrapolateLeft: "clamp",
            extrapolateRight: "clamp",
            easing: Easing.bezier(0.16, 1, 0.3, 1),
          })}px 0px`,
        }}
      >
        <SpeedLines count={14} color="#E00000" seed="cta" speed={18} />
      </AbsoluteFill>
      <Interactive.Div
        name="Logo"
        style={{
          position: "absolute",
          left: 60,
          top: 220,
          scale: interpolate(frame, [4, 24], [0.7, 1], {
            extrapolateLeft: "clamp",
            extrapolateRight: "clamp",
            easing: Easing.spring({ damping: 14 }),
            output: "perceptual-scale",
          }),
          opacity: interpolate(frame, [4, 14], [0, 1], {
            extrapolateLeft: "clamp",
            extrapolateRight: "clamp",
          }),
        }}
      >
        <Img
          src={staticFile("zns/logo.png")}
          style={{ width: 640, height: 640 }}
        />
      </Interactive.Div>
      <div
        style={{
          position: "absolute",
          left: 960,
          top: 230,
          width: 860,
          display: "flex",
          flexDirection: "column",
          alignItems: "flex-start",
        }}
      >
        <div
          style={{
            fontFamily: displayFont,
            fontStyle: "italic",
            fontWeight: 900,
            fontSize: 112,
            lineHeight: 0.95,
            color: "#FFFFFF",
            opacity: interpolate(frame, [14, 26], [0, 1], {
              extrapolateLeft: "clamp",
              extrapolateRight: "clamp",
            }),
          }}
        >
          NEED TYRES OR{" "}
          <span style={{ color: "#E00000" }}>WHEEL ALIGNMENT?</span>
        </div>
        <div
          style={{
            marginTop: 50,
            transform: "skewX(-10deg)",
            backgroundColor: "#E00000",
            paddingLeft: 40,
            paddingRight: 40,
            paddingTop: 16,
            paddingBottom: 16,
            fontFamily: bodyFont,
            fontWeight: 800,
            fontSize: 60,
            color: "#FFFFFF",
            scale: `${interpolate(
              frame,
              [26, 40, 70, 78, 86],
              [0, 1, 1, 1.06, 1],
              {
                extrapolateLeft: "clamp",
                extrapolateRight: "clamp",
                easing: Easing.spring({ damping: 12 }),
              },
            )}`,
          }}
        >
          CALL {phone}
        </div>
        <div
          style={{
            marginTop: 40,
            fontFamily: bodyFont,
            fontWeight: 600,
            fontSize: 54,
            color: "#FFFFFF",
            opacity: interpolate(frame, [36, 48], [0, 1], {
              extrapolateLeft: "clamp",
              extrapolateRight: "clamp",
            }),
          }}
        >
          {website}
        </div>
        <div
          style={{
            marginTop: 18,
            fontFamily: bodyFont,
            fontWeight: 400,
            fontSize: 36,
            lineHeight: 1.35,
            color: "#BDBDBD",
            opacity: interpolate(frame, [44, 56], [0, 1], {
              extrapolateLeft: "clamp",
              extrapolateRight: "clamp",
            }),
          }}
        >
          {address}
        </div>
      </div>
    </AbsoluteFill>
  );
};
