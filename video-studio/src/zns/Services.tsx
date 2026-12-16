import {
  AbsoluteFill,
  Easing,
  Img,
  Interactive,
  interpolate,
  staticFile,
  useCurrentFrame,
} from "remotion";
import { bodyFont, displayFont } from "./theme";

const services = [
  "Tyre Fitting",
  "Puncture Repair",
  "Quality Vehicle Tyres",
  "Wheel Alignment & Tracking",
];

// Services list on charcoal, workshop photo on a diagonal panel.
export const Services: React.FC = () => {
  const frame = useCurrentFrame();

  return (
    <AbsoluteFill name="Services" style={{ backgroundColor: "#151515" }}>
      <AbsoluteFill
        style={{
          clipPath: "polygon(57% 0, 100% 0, 100% 100%, 46% 100%)",
        }}
      >
        <Img
          src={staticFile("zns/wheel-alignment.jpg")}
          style={{
            width: "100%",
            height: "100%",
            objectFit: "cover",
            objectPosition: "70% 50%",
            scale: interpolate(frame, [0, 180], [1.18, 1.02], {
              extrapolateLeft: "clamp",
              extrapolateRight: "clamp",
            }),
          }}
        />
        <AbsoluteFill
          style={{
            background:
              "linear-gradient(90deg, rgba(21,21,21,0.7) 40%, rgba(21,21,21,0) 70%)",
          }}
        />
      </AbsoluteFill>
      <div
        style={{
          position: "absolute",
          left: 0,
          top: 0,
          width: "100%",
          height: "100%",
          clipPath: "polygon(56% 0, 57.4% 0, 47.4% 100%, 46% 100%)",
          backgroundColor: "#E00000",
          opacity: interpolate(frame, [0, 12], [0, 1], {
            extrapolateLeft: "clamp",
            extrapolateRight: "clamp",
          }),
        }}
      />
      <Interactive.Div
        name="Label"
        style={{
          position: "absolute",
          left: 120,
          top: 130,
          paddingLeft: 22,
          paddingRight: 22,
          paddingTop: 6,
          paddingBottom: 6,
          backgroundColor: "#E00000",
          fontFamily: bodyFont,
          fontWeight: 800,
          fontSize: 32,
          letterSpacing: 5,
          color: "#FFFFFF",
          opacity: interpolate(frame, [0, 10], [0, 1], {
            extrapolateLeft: "clamp",
            extrapolateRight: "clamp",
          }),
        }}
      >
        OUR SERVICES
      </Interactive.Div>
      <Interactive.Div
        name="Heading"
        style={{
          position: "absolute",
          left: 120,
          top: 200,
          width: 760,
          fontFamily: displayFont,
          fontStyle: "italic",
          fontWeight: 900,
          fontSize: 112,
          lineHeight: 0.95,
          color: "#FFFFFF",
          opacity: interpolate(frame, [6, 20], [0, 1], {
            extrapolateLeft: "clamp",
            extrapolateRight: "clamp",
          }),
          translate: interpolate(frame, [6, 24], ["-80px 0px", "0px 0px"], {
            extrapolateLeft: "clamp",
            extrapolateRight: "clamp",
            easing: Easing.bezier(0.16, 1, 0.3, 1),
          }),
        }}
      >
        THE RIGHT SERVICE FOR EVERY JOURNEY.
      </Interactive.Div>
      <div
        style={{
          position: "absolute",
          left: 120,
          top: 560,
          display: "flex",
          flexDirection: "column",
          gap: 26,
        }}
      >
        {services.map((s, i) => {
          const start = 26 + i * 12;
          return (
            <div
              key={s}
              style={{
                display: "flex",
                alignItems: "center",
                gap: 28,
                opacity: interpolate(frame, [start, start + 10], [0, 1], {
                  extrapolateLeft: "clamp",
                  extrapolateRight: "clamp",
                }),
                translate: `${interpolate(
                  frame,
                  [start, start + 16],
                  [-120, 0],
                  {
                    extrapolateLeft: "clamp",
                    extrapolateRight: "clamp",
                    easing: Easing.bezier(0.16, 1, 0.3, 1),
                  },
                )}px 0px`,
              }}
            >
              <div
                style={{
                  width: 78,
                  height: 78,
                  backgroundColor: "#E00000",
                  transform: "skewX(-12deg)",
                  display: "flex",
                  justifyContent: "center",
                  alignItems: "center",
                  fontFamily: displayFont,
                  fontStyle: "italic",
                  fontWeight: 900,
                  fontSize: 46,
                  color: "#FFFFFF",
                }}
              >
                0{i + 1}
              </div>
              <div
                style={{
                  fontFamily: bodyFont,
                  fontWeight: 600,
                  fontSize: 50,
                  color: "#FFFFFF",
                }}
              >
                {s}
              </div>
            </div>
          );
        })}
      </div>
    </AbsoluteFill>
  );
};
