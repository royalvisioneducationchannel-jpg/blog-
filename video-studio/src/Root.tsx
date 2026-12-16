import { Composition, Folder } from "remotion";
import { Footage } from "./scenes/Footage";
import { Intro } from "./scenes/Intro";
import { Outro } from "./scenes/Outro";
import { TitleCard } from "./scenes/TitleCard";
import { YouTubeVideo } from "./YouTubeVideo";
import { Cta } from "./zns/Cta";
import { Hero } from "./zns/Hero";
import { MidRangeScene, PremiumScene } from "./zns/TierScenes";
import { ZnsIntro } from "./zns/ZnsIntro";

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
      <Composition
        id="ZnsTyresIntro"
        component={ZnsIntro}
        width={1920}
        height={1080}
        fps={30}
        durationInFrames={480}
        defaultProps={{
          premiumBrands: [
            "Michelin",
            "Continental",
            "Bridgestone",
            "Pirelli",
            "Goodyear",
            "Dunlop",
            "Yokohama",
            "Toyo",
          ],
          midRangeBrands: [
            "Hankook",
            "Falken",
            "Kumho",
            "Nexen",
            "Firestone",
            "Maxxis",
            "Cooper",
            "General",
          ],
          website: "znstyres.com",
        }}
      />
      <Folder name="ZNS-Scenes">
        <Composition
          id="ZnsHero"
          component={Hero}
          width={1920}
          height={1080}
          fps={30}
          durationInFrames={105}
        />
        <Composition
          id="ZnsPremium"
          component={PremiumScene}
          width={1920}
          height={1080}
          fps={30}
          durationInFrames={150}
          defaultProps={{
            brands: [
              "Michelin",
              "Continental",
              "Bridgestone",
              "Pirelli",
              "Goodyear",
              "Dunlop",
              "Yokohama",
              "Toyo",
            ],
          }}
        />
        <Composition
          id="ZnsMidRange"
          component={MidRangeScene}
          width={1920}
          height={1080}
          fps={30}
          durationInFrames={150}
          defaultProps={{
            brands: [
              "Hankook",
              "Falken",
              "Kumho",
              "Nexen",
              "Firestone",
              "Maxxis",
              "Cooper",
              "General",
            ],
          }}
        />
        <Composition
          id="ZnsCta"
          component={Cta}
          width={1920}
          height={1080}
          fps={30}
          durationInFrames={120}
          defaultProps={{ website: "znstyres.com" }}
        />
      </Folder>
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
