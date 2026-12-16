import { Composition, Folder } from "remotion";
import { Footage } from "./scenes/Footage";
import { Intro } from "./scenes/Intro";
import { Outro } from "./scenes/Outro";
import { TitleCard } from "./scenes/TitleCard";
import { YouTubeVideo } from "./YouTubeVideo";

export const RemotionRoot: React.FC = () => {
  return (
    <>
      <Composition
        id="YouTubeVideo"
        component={YouTubeVideo}
        width={1920}
        height={1080}
        fps={30}
        durationInFrames={615}
        defaultProps={{
          title: "Video ka Title Yahan",
          subtitle: "Chota sa subtitle ya episode number",
          presenterName: "Royal Vision",
          presenterRole: "Education Channel",
        }}
      />
      <Folder name="YouTube-Scenes">
        <Composition
          id="Intro"
          component={Intro}
          width={1920}
          height={1080}
          fps={30}
          durationInFrames={120}
        />
        <Composition
          id="TitleCard"
          component={TitleCard}
          width={1920}
          height={1080}
          fps={30}
          durationInFrames={120}
          defaultProps={{
            title: "Video ka Title Yahan",
            subtitle: "Chota sa subtitle ya episode number",
          }}
        />
        <Composition
          id="Footage"
          component={Footage}
          width={1920}
          height={1080}
          fps={30}
          durationInFrames={240}
          defaultProps={{
            presenterName: "Royal Vision",
            presenterRole: "Education Channel",
          }}
        />
        <Composition
          id="Outro"
          component={Outro}
          width={1920}
          height={1080}
          fps={30}
          durationInFrames={180}
        />
      </Folder>
    </>
  );
};
