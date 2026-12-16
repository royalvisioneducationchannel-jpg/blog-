import { Video } from "@remotion/media";
import {
  AbsoluteFill,
  Easing,
  Img,
  interpolate,
  staticFile,
  useCurrentFrame,
} from "remotion";
import { Camera, Slam } from "../zns/fx";
import { Company, headingFont } from "./theme";

const clamp = { extrapolateLeft: "clamp", extrapolateRight: "clamp" } as const;

// One company (255 frames = 17 beats): logo slam, name, tagline, four service
// chips on the beat (45/60/75/90), contact bar at 120, media panel on the right.
export const CompanySection: React.FC<{ company: Company }> = ({
  company: c,
}) => {
  const frame = useCurrentFrame();
  const longName = c.name.length > 14;
  const panelIn = interpolate(frame, [0, 14], [900, 0], {
    ...clamp,
    easing: Easing.out(Easing.cubic),
  });

  return (
    <Camera punch={1.12} push={1.05}>
      <AbsoluteFill
        style={{
          backgroundColor: c.dark,
          backgroundImage: `radial-gradient(ellipse at 0% 0%, ${c.primary}55 0%, rgba(0,0,0,0) 55%), repeating-linear-gradient(-60deg, rgba(255,255,255,0.03) 0px, rgba(255,255,255,0.03) 2px, rgba(0,0,0,0) 2px, rgba(0,0,0,0) 28px)`,
        }}
      />
      {/* Huge faded index number */}
      <div
        style={{
          position: "absolute",
          left: 520,
          top: -60,
          fontFamily: headingFont,
          fontWeight: 900,
          fontSize: 520,
          lineHeight: 1,
          color: "transparent",
          WebkitTextStroke: "3px rgba(255,255,255,0.07)",
          translate: `${interpolate(frame, [0, 255], [0, -120])}px 0px`,
        }}
      >
        {c.index}
      </div>

      {/* Media panel */}
      <AbsoluteFill
        style={{
          left: 1010,
          clipPath: "polygon(20% 0, 100% 0, 100% 100%, 0 100%)",
          translate: `${panelIn}px 0px`,
        }}
      >
        {c.media.type === "video" ? (
          <Video
            src={staticFile(`bsa/clips/${c.media.src}`)}
            muted
            loop
            playbackRate={0.6}
            objectFit="cover"
            style={{ width: "100%", height: "100%" }}
          />
        ) : (
          <Img
            src={staticFile(`bsa/photos/${c.media.src}`)}
            style={{
              width: "100%",
              height: "100%",
              objectFit: "cover",
              scale: `${interpolate(frame, [0, 255], [1.18, 1.02])}`,
            }}
          />
        )}
        <AbsoluteFill
          style={{
            background: `linear-gradient(90deg, ${c.dark}CC 0%, ${c.dark}00 45%)`,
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
          clipPath: "polygon(1010px 1080px, 1190px 0, 1204px 0, 1024px 1080px)",
          backgroundColor: c.primary,
          translate: `${panelIn}px 0px`,
        }}
      />

      {/* Logo card */}
      <div style={{ position: "absolute", left: 110, top: 80 }}>
        <Slam from={2.4}>
          <div
            style={{
              width: 210,
              height: 210,
              borderRadius: 24,
              backgroundColor: "#FFFFFF",
              boxShadow: `0 24px 60px rgba(0,0,0,0.5), 0 0 0 6px ${c.primary}`,
              display: "flex",
              justifyContent: "center",
              alignItems: "center",
              overflow: "hidden",
            }}
          >
            <Img
              src={staticFile(`bsa/logos/${c.logo}`)}
              style={{ width: 184, height: 184, objectFit: "contain" }}
            />
          </div>
        </Slam>
      </div>

      {/* Text block */}
      <div
        style={{
          position: "absolute",
          left: 110,
          top: 330,
          width: 900,
          display: "flex",
          flexDirection: "column",
          alignItems: "flex-start",
          gap: 22,
        }}
      >
        <div
          style={{
            display: "flex",
            alignItems: "center",
            gap: 16,
            fontFamily: headingFont,
            fontWeight: 700,
            fontSize: 28,
            letterSpacing: 5,
            color: "#D39B1F",
            clipPath: `inset(0 ${interpolate(frame, [6, 20], [100, 0], clamp)}% 0 0)`,
          }}
        >
          <span
            style={{
              backgroundColor: "#D39B1F",
              color: "#041C39",
              paddingLeft: 12,
              paddingRight: 12,
              whiteSpace: "nowrap",
              flexShrink: 0,
            }}
          >
            {c.index} / 07
          </span>
          {c.sector.toUpperCase()}
        </div>
        <Slam
          at={8}
          from={1.5}
          style={{
            fontFamily: headingFont,
            fontWeight: 900,
            fontSize: longName ? 80 : 112,
            lineHeight: 0.98,
            color: "#FFFFFF",
            transformOrigin: "left center",
          }}
        >
          {c.name}
        </Slam>
        <div
          style={{
            fontFamily: headingFont,
            fontWeight: 500,
            fontSize: 36,
            color: "#E4E8EF",
            opacity: interpolate(frame, [18, 30], [0, 1], clamp),
            translate: `${interpolate(frame, [18, 32], [-50, 0], {
              ...clamp,
              easing: Easing.out(Easing.cubic),
            })}px 0px`,
          }}
        >
          {c.tagline}
        </div>
        <div
          style={{
            display: "grid",
            gridTemplateColumns: "repeat(2, 400px)",
            gap: 18,
            marginTop: 14,
          }}
        >
          {c.services.map((s, i) => (
            <Slam key={s} at={45 + i * 15} from={0.4}>
              <div
                style={{
                  display: "flex",
                  alignItems: "center",
                  gap: 16,
                  paddingTop: 14,
                  paddingBottom: 14,
                  paddingLeft: 20,
                  backgroundColor: "rgba(255,255,255,0.08)",
                  borderLeft: `8px solid ${c.primary}`,
                  fontFamily: headingFont,
                  fontWeight: 700,
                  fontSize: 32,
                  color: "#FFFFFF",
                }}
              >
                {s}
              </div>
            </Slam>
          ))}
        </div>
      </div>

      {/* Contact bar */}
      <div
        style={{
          position: "absolute",
          left: 110,
          bottom: 70,
          display: "flex",
          gap: 20,
          opacity: interpolate(frame, [120, 128], [0, 1], clamp),
          translate: `0px ${interpolate(frame, [120, 134], [60, 0], {
            ...clamp,
            easing: Easing.out(Easing.cubic),
          })}px`,
        }}
      >
        {[c.website, c.phone].filter(Boolean).map((t, i) => (
          <div
            key={t}
            style={{
              paddingTop: 12,
              paddingBottom: 12,
              paddingLeft: 26,
              paddingRight: 26,
              borderRadius: 999,
              backgroundColor: i === 0 ? c.primary : "#FFFFFF",
              color: i === 0 ? "#FFFFFF" : c.dark,
              fontFamily: headingFont,
              fontWeight: 800,
              fontSize: 34,
            }}
          >
            {i === 0 ? "" : "CALL "}
            {t}
          </div>
        ))}
      </div>
    </Camera>
  );
};
