import { Video } from "@remotion/media";
import { AbsoluteFill, Sequence, staticFile, useVideoConfig } from "remotion";
import { LowerThird } from "../components/LowerThird";

export type FootageProps = {
  presenterName: string;
  presenterRole: string;
};

// Main footage. Replace public/footage.mp4 with your recording,
// then set this scene's durationInFrames (Root.tsx + YouTubeVideo.tsx) to its length.
export const Footage: React.FC<FootageProps> = ({
  presenterName,
  presenterRole,
}) => {
  const { fps } = useVideoConfig();

  return (
    <AbsoluteFill name="Footage" style={{ backgroundColor: "#000000" }}>
      <Video
        name="Main footage"
        src={staticFile("footage.mp4")}
        trimBefore={0}
        objectFit="cover"
        style={{ width: "100%", height: "100%" }}
      />
      <Sequence name="Lower third" from={1 * fps} durationInFrames={5 * fps}>
        <LowerThird name={presenterName} role={presenterRole} />
      </Sequence>
    </AbsoluteFill>
  );
};
