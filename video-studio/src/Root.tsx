import { Composition, Folder } from "remotion";
import { Footage } from "./scenes/Footage";
import { Intro } from "./scenes/Intro";
import { Outro } from "./scenes/Outro";
import { TitleCard } from "./scenes/TitleCard";
import { YouTubeVideo } from "./YouTubeVideo";
import { BSA_TOTAL, BsaVideo } from "./bsa/BsaVideo";
import { CompanySection } from "./bsa/CompanySection";
import { GroupIntro } from "./bsa/GroupIntro";
import { GroupOutro } from "./bsa/GroupOutro";
import { companies } from "./bsa/theme";
import { Finale } from "./zns/Finale";
import { IntroHook } from "./zns/IntroHook";
import { LogoDrop } from "./zns/LogoDrop";
import { ServiceCuts } from "./zns/ServiceCuts";
import { MidRangeTier, PremiumTier } from "./zns/Tiers";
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
        durationInFrames={900}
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
            { name: "Cooper", logo: "cooper.svg" },
            { name: "General", logo: "general.svg" },
          ],
          phone: "01908 991123",
          website: "znstyres.com",
          address:
            "Unit 7 Pristine Business Park, Woburn Sands, Milton Keynes MK17 8UD",
        }}
      />
      <Folder name="ZNS-Scenes">
        <Composition
          id="ZnsHook"
          component={IntroHook}
          width={1920}
          height={1080}
          fps={30}
          durationInFrames={120}
        />
        <Composition
          id="ZnsLogoDrop"
          component={LogoDrop}
          width={1920}
          height={1080}
          fps={30}
          durationInFrames={90}
        />
        <Composition
          id="ZnsServices"
          component={ServiceCuts}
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
          durationInFrames={180}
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
          durationInFrames={180}
          defaultProps={{
            brands: [
              { name: "Hankook", logo: "hankook.svg" },
              { name: "Falken", logo: "falken.svg" },
              { name: "Kumho", logo: "" },
              { name: "Nexen", logo: "nexen.svg" },
              { name: "Firestone", logo: "" },
              { name: "BFGoodrich", logo: "bfgoodrich.svg" },
              { name: "Cooper", logo: "cooper.svg" },
              { name: "General", logo: "general.svg" },
            ],
          }}
        />
        <Composition
          id="ZnsFinale"
          component={Finale}
          width={1920}
          height={1080}
          fps={30}
          durationInFrames={150}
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
      <Composition
        id="BsaAllianceVideo"
        component={BsaVideo}
        width={1920}
        height={1080}
        fps={30}
        durationInFrames={BSA_TOTAL}
      />
      <Folder name="BSA-Scenes">
        <Composition
          id="BsaGroupIntro"
          component={GroupIntro}
          width={1920}
          height={1080}
          fps={30}
          durationInFrames={240}
        />
        <Composition
          id="BsaCompany"
          component={CompanySection}
          width={1920}
          height={1080}
          fps={30}
          durationInFrames={255}
          defaultProps={{ company: companies[0] }}
        />
        <Composition
          id="BsaGroupOutro"
          component={GroupOutro}
          width={1920}
          height={1080}
          fps={30}
          durationInFrames={210}
        />
      </Folder>
    </>
  );
};
