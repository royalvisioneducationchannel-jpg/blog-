import { Video } from "@remotion/media";
import {
  AbsoluteFill,
  Easing,
  Img,
  interpolate,
  random,
  Sequence,
  staticFile,
  useCurrentFrame,
} from "remotion";
import { Flash } from "../zns/fx";
import {
  CircleBurst,
  DrawLine,
  LetterStagger,
  LightStreak,
  MaskUp,
  MovingStripes,
  overshoot,
  Particles,
  rgbShadow,
  WhipIn,
} from "./mfx";
import { companies, Company, headingFont } from "./theme";

const clamp = { extrapolateLeft: "clamp", extrapolateRight: "clamp" } as const;
const GOLD = "#D39B1F";

// Section = 255 frames (17 beats), cut into four shots:
//   0-50    logo reveal (circle burst, 3D flip, letter stagger)
//   50-110  kinetic services, one per beat over full-bleed media
//   110-170 tagline with media in a growing circle
//   170-255 lockup: logo, name, website/phone
// Cue frames match scripts/make_bsa_audio.py.
export const SHOT_SERVICES = 50;
export const SHOT_TAGLINE = 110;
export const SHOT_LOCKUP = 170;

const Media: React.FC<{ c: Company; zoom: [number, number]; len: number }> = ({
  c,
  zoom,
  len,
}) => {
  const frame = useCurrentFrame();
  const scale = interpolate(frame, [0, len], zoom, clamp);
  return c.media.type === "video" ? (
    <Video
      src={staticFile(`bsa/clips/${c.media.src}`)}
      muted
      loop
      playbackRate={0.7}
      objectFit="cover"
      style={{ width: "100%", height: "100%", scale: `${scale}` }}
    />
  ) : (
    <Img
      src={staticFile(`bsa/photos/${c.media.src}`)}
      style={{
        width: "100%",
        height: "100%",
        objectFit: "cover",
        scale: `${scale}`,
      }}
    />
  );
};

const LogoDisc: React.FC<{ c: Company; size: number }> = ({ c, size }) => (
  <div
    style={{
      width: size,
      height: size,
      borderRadius: "50%",
      backgroundColor: "#FFFFFF",
      boxShadow: `0 0 0 ${size * 0.03}px ${c.primary}, 0 0 0 ${size * 0.06}px #FFFFFF33, 0 30px 80px rgba(0,0,0,0.55)`,
      display: "flex",
      justifyContent: "center",
      alignItems: "center",
      overflow: "hidden",
    }}
  >
    <Img
      src={staticFile(`bsa/logos/${c.logo}`)}
      style={{ width: size * 0.74, height: size * 0.74, objectFit: "contain" }}
    />
  </div>
);

// ---- Shot 1: logo reveal --------------------------------------------------
const Reveal: React.FC<{ c: Company }> = ({ c }) => {
  const frame = useCurrentFrame();
  const flip = interpolate(frame, [6, 22], [0, 1], {
    ...clamp,
    easing: overshoot,
  });
  const tilt = interpolate(frame, [0, 50], [10, -4]);
  const bigIndex = interpolate(frame, [0, 14], [3, 1], {
    ...clamp,
    easing: Easing.out(Easing.cubic),
  });
  return (
    <AbsoluteFill
      style={{
        background: `radial-gradient(circle at 50% 40%, ${c.primary}66 0%, ${c.dark} 60%)`,
        backgroundColor: c.dark,
        perspective: 1400,
      }}
    >
      <Particles color={c.primary} count={30} seed={c.index} />
      <AbsoluteFill
        style={{
          justifyContent: "center",
          alignItems: "center",
          fontFamily: headingFont,
          fontWeight: 900,
          fontSize: 760,
          color: "transparent",
          WebkitTextStroke: `4px ${c.primary}55`,
          scale: `${bigIndex}`,
          filter: `blur(${(bigIndex - 1) * 8}px)`,
          translate: `0px ${interpolate(frame, [0, 50], [-20, -80])}px`,
        }}
      >
        {c.index}
      </AbsoluteFill>
      <CircleBurst color={c.primary} x={960} y={385} />
      <AbsoluteFill
        style={{
          alignItems: "center",
          paddingTop: 220,
          rotate: `x ${tilt}deg`,
        }}
      >
        <div
          style={{
            scale: `${flip}`,
            rotate: `y ${(1 - flip) * 200}deg`,
            opacity: frame < 6 ? 0 : 1,
          }}
        >
          <LogoDisc c={c} size={330} />
        </div>
        <LetterStagger
          text={c.name}
          at={14}
          step={c.name.length > 16 ? 0.8 : 1.4}
          style={{
            marginTop: 40,
            justifyContent: "center",
            fontFamily: headingFont,
            fontWeight: 900,
            fontSize: c.name.length > 16 ? 96 : 124,
            color: "#FFFFFF",
            letterSpacing: 2,
            maxWidth: 1700,
            textShadow: rgbShadow(frame, 22, 6, 10),
          }}
        />
        <MaskUp at={28} style={{ marginTop: 14 }}>
          <div
            style={{
              fontFamily: headingFont,
              fontWeight: 700,
              fontSize: 34,
              letterSpacing: 10,
              color: GOLD,
            }}
          >
            {c.sector.toUpperCase()}
          </div>
        </MaskUp>
      </AbsoluteFill>
      <LightStreak at={20} y={385} color={c.primary} />
    </AbsoluteFill>
  );
};

// ---- Shot 2: kinetic services ---------------------------------------------
const Services: React.FC<{ c: Company }> = ({ c }) => {
  const frame = useCurrentFrame();
  const k = Math.min(3, Math.floor(frame / 15));
  const local = frame - k * 15;
  const inP = interpolate(local, [0, 6], [0, 1], {
    ...clamp,
    easing: Easing.out(Easing.cubic),
  });
  const outP = k < 3 ? interpolate(local, [11, 15], [0, 1], clamp) : 0;
  const shake = Math.max(0, 1 - local / 8) * 16;
  const sx = (random(`ss${frame}`) - 0.5) * shake;
  const sy = (random(`sy${frame}`) - 0.5) * shake;
  const bar = interpolate(local, [0, 7], [0, 1], {
    ...clamp,
    easing: Easing.out(Easing.cubic),
  });

  return (
    <AbsoluteFill style={{ backgroundColor: c.dark, overflow: "hidden" }}>
      <AbsoluteFill style={{ translate: `${sx}px ${sy}px` }}>
        <Media c={c} zoom={[1.08, 1.35]} len={60} />
      </AbsoluteFill>
      <AbsoluteFill
        style={{
          background: `linear-gradient(90deg, ${c.dark}F2 0%, ${c.dark}B3 45%, ${c.dark}40 100%)`,
        }}
      />
      <AbsoluteFill style={{ opacity: 0.12 }}>
        <MovingStripes color={c.primary} speed={6} />
      </AbsoluteFill>
      <div
        style={{
          position: "absolute",
          left: 120,
          top: 110,
          display: "flex",
          alignItems: "center",
          gap: 20,
          fontFamily: headingFont,
          fontWeight: 800,
          fontSize: 30,
          letterSpacing: 8,
          color: "#FFFFFF",
        }}
      >
        <span style={{ color: GOLD }}>{c.name}</span>
        <span style={{ opacity: 0.6 }}>· WHAT WE DO</span>
      </div>
      <div
        style={{
          position: "absolute",
          left: 120,
          top: 380,
          translate: `${sx}px ${sy}px`,
        }}
      >
        <div
          style={{
            position: "absolute",
            left: -30,
            top: 20,
            height: 150,
            width: 1300 * bar,
            backgroundColor: c.primary,
            transform: "skewX(-12deg)",
            opacity: 1 - outP,
          }}
        />
        <div
          style={{
            position: "relative",
            fontFamily: headingFont,
            fontStyle: "italic",
            fontWeight: 900,
            fontSize: c.services[k].length > 14 ? 118 : 150,
            lineHeight: 1.25,
            whiteSpace: "nowrap",
            color: "#FFFFFF",
            textShadow: rgbShadow(local, 0, 5, 18),
            opacity: inP * (1 - outP),
            scale: `${(2.2 - 1.2 * inP) * (1 + outP * 0.5)}`,
            transformOrigin: "left center",
            filter: `blur(${(1 - inP) * 16 + outP * 14}px)`,
          }}
        >
          {c.services[k].toUpperCase()}
        </div>
      </div>
      <div
        style={{
          position: "absolute",
          left: 120,
          bottom: 130,
          display: "flex",
          alignItems: "center",
          gap: 24,
          fontFamily: headingFont,
          fontWeight: 900,
          fontSize: 64,
          color: "#FFFFFF",
        }}
      >
        <span>0{k + 1}</span>
        <div style={{ width: 400, height: 6, backgroundColor: "#FFFFFF33" }}>
          <div
            style={{
              width: `${interpolate(frame, [0, 60], [0, 100], clamp)}%`,
              height: "100%",
              backgroundColor: c.primary,
            }}
          />
        </div>
        <span style={{ fontSize: 32, opacity: 0.6 }}>04</span>
      </div>
    </AbsoluteFill>
  );
};

// ---- Shot 3: tagline + media circle ---------------------------------------
const Tagline: React.FC<{ c: Company }> = ({ c }) => {
  const frame = useCurrentFrame();
  const r = interpolate(frame, [0, 16], [0, 430], {
    ...clamp,
    easing: overshoot,
  });
  const words = c.tagline.split(" ");
  return (
    <AbsoluteFill style={{ backgroundColor: c.primary, overflow: "hidden" }}>
      <AbsoluteFill style={{ opacity: 0.18 }}>
        <MovingStripes color={c.dark} speed={-4} />
      </AbsoluteFill>
      <div
        style={{
          position: "absolute",
          left: 1400 - r,
          top: 540 - r,
          width: r * 2,
          height: r * 2,
          borderRadius: "50%",
          overflow: "hidden",
          boxShadow: `0 0 0 14px ${c.dark}, 0 40px 90px rgba(0,0,0,0.45)`,
        }}
      >
        <Media c={c} zoom={[1.3, 1.05]} len={60} />
      </div>
      <svg
        width="1080"
        height="1080"
        style={{
          position: "absolute",
          left: 1400 - 540,
          top: 0,
          rotate: `${frame * 1.5}deg`,
          opacity: interpolate(frame, [8, 16], [0, 1], clamp),
        }}
      >
        <circle
          cx="540"
          cy="540"
          r="490"
          fill="none"
          stroke="#FFFFFF"
          strokeWidth="5"
          strokeDasharray="30 22"
        />
      </svg>
      <div
        style={{
          position: "absolute",
          left: 110,
          top: 0,
          bottom: 0,
          width: 820,
          display: "flex",
          flexDirection: "column",
          justifyContent: "center",
          gap: 26,
        }}
      >
        <MaskUp at={2}>
          <div
            style={{
              fontFamily: headingFont,
              fontWeight: 800,
              fontSize: 30,
              letterSpacing: 10,
              color: c.dark,
            }}
          >
            {c.name}
          </div>
        </MaskUp>
        <div style={{ display: "flex", flexWrap: "wrap", columnGap: 26 }}>
          {words.map((w, i) => (
            <MaskUp key={i} at={6 + i * 4} len={8}>
              <div
                style={{
                  fontFamily: headingFont,
                  fontWeight: 900,
                  fontSize: words.length > 5 ? 88 : 110,
                  lineHeight: 1.08,
                  color: i === words.length - 1 ? c.dark : "#FFFFFF",
                }}
              >
                {w}
              </div>
            </MaskUp>
          ))}
        </div>
        <DrawLine at={20} width={360} color={c.dark} thickness={10} />
      </div>
    </AbsoluteFill>
  );
};

// ---- Shot 4: lockup ---------------------------------------------------------
const Lockup: React.FC<{ c: Company }> = ({ c }) => {
  const frame = useCurrentFrame();
  const logoP = interpolate(frame, [0, 14], [0, 1], {
    ...clamp,
    easing: overshoot,
  });
  const float = Math.sin(frame / 18) * 6;
  const contacts = [c.website, c.phone ? `CALL ${c.phone}` : ""].filter(
    Boolean,
  );
  return (
    <AbsoluteFill
      style={{
        background: `radial-gradient(ellipse at 30% 50%, ${c.primary}55 0%, ${c.dark} 65%)`,
        backgroundColor: c.dark,
        perspective: 1600,
      }}
    >
      <Particles color={GOLD} count={26} seed={`l${c.index}`} />
      <CircleBurst color={c.primary} ring={GOLD} x={460} y={540} />
      <AbsoluteFill
        style={{
          flexDirection: "row",
          alignItems: "center",
          paddingLeft: 260,
          gap: 70,
          rotate: `y ${float}deg`,
        }}
      >
        <div
          style={{
            scale: `${logoP}`,
            rotate: `${(1 - logoP) * -120}deg`,
          }}
        >
          <LogoDisc c={c} size={400} />
        </div>
        <div
          style={{
            width: 8,
            height: interpolate(frame, [8, 22], [0, 420], {
              ...clamp,
              easing: Easing.out(Easing.cubic),
            }),
            backgroundColor: GOLD,
          }}
        />
        <div
          style={{
            display: "flex",
            flexDirection: "column",
            gap: 22,
            width: 1000,
          }}
        >
          <MaskUp at={10}>
            <div
              style={{
                fontFamily: headingFont,
                fontWeight: 700,
                fontSize: 30,
                letterSpacing: 10,
                color: GOLD,
              }}
            >
              {c.index} / 0{companies.length} · BS ALLIANCE
            </div>
          </MaskUp>
          <LetterStagger
            text={c.name}
            at={12}
            step={0.7}
            style={{
              fontFamily: headingFont,
              fontWeight: 900,
              fontSize: c.name.length > 16 ? 76 : 100,
              lineHeight: 1.02,
              color: "#FFFFFF",
              maxWidth: 1000,
            }}
          />
          <div style={{ display: "flex", gap: 18, marginTop: 14 }}>
            {contacts.map((t, i) => {
              const p = interpolate(frame, [22 + i * 7, 32 + i * 7], [0, 1], {
                ...clamp,
                easing: overshoot,
              });
              return (
                <div
                  key={t}
                  style={{
                    paddingTop: 14,
                    paddingBottom: 14,
                    paddingLeft: 30,
                    paddingRight: 30,
                    borderRadius: 999,
                    backgroundColor: i === 0 ? c.primary : "#FFFFFF",
                    color: i === 0 ? "#FFFFFF" : c.dark,
                    fontFamily: headingFont,
                    fontWeight: 800,
                    fontSize: 36,
                    whiteSpace: "nowrap",
                    opacity: Math.min(1, p * 2),
                    translate: `${(1 - p) * 120}px 0px`,
                  }}
                >
                  {t}
                </div>
              );
            })}
          </div>
        </div>
      </AbsoluteFill>
      <LightStreak at={30} y={540} color={GOLD} len={18} />
    </AbsoluteFill>
  );
};

export const CompanySection: React.FC<{ company: Company }> = ({
  company: c,
}) => {
  return (
    <AbsoluteFill style={{ backgroundColor: c.dark, overflow: "hidden" }}>
      <Sequence durationInFrames={SHOT_SERVICES + 8}>
        <Reveal c={c} />
      </Sequence>
      <Sequence
        from={SHOT_SERVICES}
        durationInFrames={SHOT_TAGLINE - SHOT_SERVICES + 8}
      >
        <WhipIn dir={1}>
          <Services c={c} />
        </WhipIn>
      </Sequence>
      <Sequence
        from={SHOT_TAGLINE}
        durationInFrames={SHOT_LOCKUP - SHOT_TAGLINE + 8}
      >
        <WhipIn dir={-1}>
          <Tagline c={c} />
        </WhipIn>
      </Sequence>
      <Sequence from={SHOT_LOCKUP}>
        <Lockup c={c} />
        <Flash length={6} />
      </Sequence>
    </AbsoluteFill>
  );
};
