import {
  AbsoluteFill,
  Img,
  interpolate,
  Sequence,
  staticFile,
  useCurrentFrame,
} from "remotion";
import { Camera, Flash, OutlineMarquee, Slam } from "./fx";
import { bodyFont, displayFont } from "./theme";
import { VehicleIcon } from "./VehicleIcon";

const big = {
  fontFamily: displayFont,
  fontStyle: "italic",
  fontWeight: 900,
  lineHeight: 0.9,
  textAlign: "center",
} as const;

const Label: React.FC<{ n: string; text: string; dark?: boolean }> = ({
  n,
  text,
  dark,
}) => (
  <div
    style={{
      position: "absolute",
      left: 110,
      top: 100,
      display: "flex",
      alignItems: "center",
      gap: 18,
      fontFamily: bodyFont,
      fontWeight: 800,
      fontSize: 30,
      letterSpacing: 6,
      color: dark ? "#151515" : "#FFFFFF",
    }}
  >
    <span
      style={{
        backgroundColor: dark ? "#151515" : "#FFFFFF",
        color: dark ? "#FFFFFF" : "#E00000",
        paddingLeft: 12,
        paddingRight: 12,
      }}
    >
      {n}
    </span>
    {text}
  </div>
);

const Photo: React.FC<{ blur: number }> = ({ blur }) => {
  const frame = useCurrentFrame();
  return (
    <Img
      src={staticFile("zns/wheel-alignment.jpg")}
      style={{
        position: "absolute",
        width: "100%",
        height: "100%",
        objectFit: "cover",
        objectPosition: "75% 40%",
        filter: `blur(${blur}px)`,
        scale: `${interpolate(frame, [0, 30], [1.35, 1.15])}`,
      }}
    />
  );
};

// 6 hard cuts, one per second (2 beats), each a punchy full-screen card.
export const ServiceCuts: React.FC = () => {
  return (
    <AbsoluteFill style={{ backgroundColor: "#151515" }}>
      <Sequence durationInFrames={30}>
        <Camera punch={1.3}>
          <AbsoluteFill style={{ backgroundColor: "#E00000" }} />
          <OutlineMarquee
            text="FITTING"
            font={displayFont}
            top={330}
            speed={14}
          />
          <Label n="01" text="OUR SERVICES" />
          <AbsoluteFill
            style={{ justifyContent: "center", alignItems: "center" }}
          >
            <Slam style={{ ...big, fontSize: 330, color: "#FFFFFF" }}>
              TYRE FITTING
            </Slam>
          </AbsoluteFill>
        </Camera>
      </Sequence>
      <Sequence from={30} durationInFrames={30}>
        <Camera punch={1.3}>
          <Photo blur={14} />
          <AbsoluteFill style={{ backgroundColor: "rgba(10,10,10,0.78)" }} />
          <Label n="02" text="OUR SERVICES" />
          <AbsoluteFill
            style={{ justifyContent: "center", alignItems: "center" }}
          >
            <Slam style={{ ...big, fontSize: 260, color: "#FFFFFF" }}>
              PUNCTURE
            </Slam>
            <Slam at={4} style={{ ...big, fontSize: 260, color: "#E00000" }}>
              REPAIR
            </Slam>
          </AbsoluteFill>
        </Camera>
        <Flash length={5} />
      </Sequence>
      <Sequence from={60} durationInFrames={30}>
        <Camera punch={1.15} push={1.12}>
          <Photo blur={0} />
          <AbsoluteFill
            style={{
              background:
                "linear-gradient(90deg, rgba(10,10,10,0.92) 0%, rgba(10,10,10,0.6) 45%, rgba(10,10,10,0) 75%)",
            }}
          />
          <Label n="03" text="OUR SERVICES" />
          <AbsoluteFill style={{ justifyContent: "center", paddingLeft: 110 }}>
            <Slam
              from={1.6}
              style={{
                ...big,
                textAlign: "left",
                fontSize: 230,
                color: "#FFFFFF",
              }}
            >
              WHEEL
            </Slam>
            <Slam
              at={3}
              from={1.6}
              style={{
                ...big,
                textAlign: "left",
                fontSize: 230,
                color: "#E00000",
              }}
            >
              ALIGNMENT
            </Slam>
          </AbsoluteFill>
        </Camera>
      </Sequence>
      <Sequence from={90} durationInFrames={30}>
        <Camera punch={1.3}>
          <AbsoluteFill style={{ backgroundColor: "#FFFFFF" }} />
          <OutlineMarquee
            text="TRACKING"
            font={displayFont}
            top={330}
            speed={-14}
          />
          <Label n="04" text="OUR SERVICES" dark />
          <AbsoluteFill
            style={{ justifyContent: "center", alignItems: "center" }}
          >
            <Slam style={{ ...big, fontSize: 300, color: "#151515" }}>
              &amp; <span style={{ color: "#E00000" }}>TRACKING</span>
            </Slam>
          </AbsoluteFill>
        </Camera>
        <Flash color="#E00000" length={5} />
      </Sequence>
      <Sequence from={120} durationInFrames={30}>
        <Camera punch={1.2}>
          <AbsoluteFill style={{ backgroundColor: "#111111" }} />
          <AbsoluteFill
            style={{ justifyContent: "center", alignItems: "center", gap: 60 }}
          >
            <Slam style={{ ...big, fontSize: 150, color: "#FFFFFF" }}>
              FOR EVERY VEHICLE
            </Slam>
            <div style={{ display: "flex", gap: 90 }}>
              {[
                { k: "car", l: "CARS" },
                { k: "suv", l: "JEEPS & SUVs" },
                { k: "van", l: "MINIVANS" },
              ].map((v, i) => (
                <Slam key={v.k} at={4 + i * 3} from={0.3}>
                  <div
                    style={{
                      display: "flex",
                      flexDirection: "column",
                      alignItems: "center",
                      gap: 18,
                    }}
                  >
                    <VehicleIcon kind={v.k} />
                    <div
                      style={{
                        fontFamily: bodyFont,
                        fontWeight: 800,
                        fontSize: 46,
                        letterSpacing: 3,
                        color: "#FFFFFF",
                      }}
                    >
                      {v.l}
                    </div>
                  </div>
                </Slam>
              ))}
            </div>
          </AbsoluteFill>
        </Camera>
      </Sequence>
      <Sequence from={150} durationInFrames={30}>
        <Camera punch={1.4} shake={10}>
          <AbsoluteFill style={{ backgroundColor: "#E00000" }} />
          <AbsoluteFill
            style={{ justifyContent: "center", alignItems: "center" }}
          >
            <Slam style={{ ...big, fontSize: 210, color: "#FFFFFF" }}>
              TRUSTED BRANDS.
            </Slam>
            <Slam at={4} style={{ ...big, fontSize: 210, color: "#151515" }}>
              EXPERT FITTING.
            </Slam>
          </AbsoluteFill>
        </Camera>
        <Flash length={5} />
      </Sequence>
    </AbsoluteFill>
  );
};
