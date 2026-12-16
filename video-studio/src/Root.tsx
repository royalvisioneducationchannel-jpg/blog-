import { Composition, Folder } from "remotion";
import { Footage } from "./scenes/Footage";
import { Intro } from "./scenes/Intro";
import { Outro } from "./scenes/Outro";
import { TitleCard } from "./scenes/TitleCard";
import { YouTubeVideo } from "./YouTubeVideo";
import { Contact } from "./zns/Contact";
import { LogoReveal } from "./zns/LogoReveal";
import { Opening } from "./zns/Opening";
import { Services } from "./zns/Services";
import { MidRangeTier, PremiumTier } from "./zns/Tiers";
import { Vehicles } from "./zns/Vehicles";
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
        durationInFrames={933}
        defaultProps={{
          premiumBrands: [
            { name: "Michelin", logo: "" },
            { name: "Continental", logo: "continental.svg" },
            { name: "Bridgestone", logo: "bridgestone.svg" },
            { name: "Pirelli", logo: "pirelli.svg" },
            { name: "Goodyear", logo: "" },
            { name: "Dunlop", logo: "" },
            { name: "Yokohama", logo: "" },
            { name: "Toyo", logo: "toyo.svg" },
          ],
          midRangeBrands: [
            { name: "Hankook", logo: "hankook.svg" },
            { name: "Falken", logo: "falken.svg" },
            { name: "Kumho", logo: "" },
            { name: "Nexen", logo: "nexen.svg" },
            { name: "Firestone", logo: "" },
            { name: "BFGoodrich", logo: "bfgoodrich.svg" },
            { name: "Cooper", logo: "" },
            { name: "General", logo: "" },
          ],
          phone: "01908 991123",
          website: "znstyres.com",
          address:
            "Unit 7 Pristine Business Park, Woburn Sands, Milton Keynes MK17 8UD",
        }}
      />
      <Folder name="ZNS-Scenes">
        <Composition
          id="ZnsOpening"
          component={Opening}
          width={1920}
          height={1080}
          fps={30}
          durationInFrames={90}
        />
        <Composition
          id="ZnsLogo"
          component={LogoReveal}
          width={1920}
          height={1080}
          fps={30}
          durationInFrames={120}
        />
        <Composition
          id="ZnsServices"
          component={Services}
          width={1920}
          height={1080}
          fps={30}
          durationInFrames={180}
        />
        <Composition
          id="ZnsPremium"
          component={PremiumTier}
          width={1920}
          height={1080}
          fps={30}
          durationInFrames={165}
          defaultProps={{
            brands: [
              { name: "Michelin", logo: "" },
              { name: "Continental", logo: "continental.svg" },
              { name: "Bridgestone", logo: "bridgestone.svg" },
              { name: "Pirelli", logo: "pirelli.svg" },
              { name: "Goodyear", logo: "" },
              { name: "Dunlop", logo: "" },
              { name: "Yokohama", logo: "" },
              { name: "Toyo", logo: "toyo.svg" },
            ],
          }}
        />
        <Composition
          id="ZnsMidRange"
          component={MidRangeTier}
          width={1920}
          height={1080}
          fps={30}
          durationInFrames={165}
          defaultProps={{
            brands: [
              { name: "Hankook", logo: "hankook.svg" },
              { name: "Falken", logo: "falken.svg" },
              { name: "Kumho", logo: "" },
              { name: "Nexen", logo: "nexen.svg" },
              { name: "Firestone", logo: "" },
              { name: "BFGoodrich", logo: "bfgoodrich.svg" },
              { name: "Cooper", logo: "" },
              { name: "General", logo: "" },
            ],
          }}
        />
        <Composition
          id="ZnsVehicles"
          component={Vehicles}
          width={1920}
          height={1080}
          fps={30}
          durationInFrames={105}
        />
        <Composition
          id="ZnsContact"
          component={Contact}
          width={1920}
          height={1080}
          fps={30}
          durationInFrames={180}
          defaultProps={{
            phone: "01908 991123",
            website: "znstyres.com",
            address:
              "Unit 7 Pristine Business Park, Woburn Sands, Milton Keynes MK17 8UD",
          }}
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
