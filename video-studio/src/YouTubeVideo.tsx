import { linearTiming, TransitionSeries } from "@remotion/transitions";
import { fade } from "@remotion/transitions/fade";
import { slide } from "@remotion/transitions/slide";
import { Footage } from "./scenes/Footage";
import { Intro } from "./scenes/Intro";
import { Outro } from "./scenes/Outro";
import { TitleCard } from "./scenes/TitleCard";

export type YouTubeVideoProps = {
  title: string;
  subtitle: string;
  presenterName: string;
  presenterRole: string;
};

// Full 16:9 YouTube video: Intro -> Title -> Footage -> Outro.
// Total = sum of scenes - transitions (120+120+240+180 - 3*15 = 615 frames).
// If you change a duration here, update the matching value in Root.tsx.
export const YouTubeVideo: React.FC<YouTubeVideoProps> = ({
  title,
  subtitle,
  presenterName,
  presenterRole,
}) => {
  return (
    <TransitionSeries name="Video timeline">
      <TransitionSeries.Sequence name="Intro" durationInFrames={120}>
        <Intro />
      </TransitionSeries.Sequence>
      <TransitionSeries.Transition
        presentation={fade()}
        timing={linearTiming({ durationInFrames: 15 })}
      />
      <TransitionSeries.Sequence name="Title" durationInFrames={120}>
        <TitleCard title={title} subtitle={subtitle} />
      </TransitionSeries.Sequence>
      <TransitionSeries.Transition
        presentation={slide({ direction: "from-right" })}
        timing={linearTiming({ durationInFrames: 15 })}
      />
      <TransitionSeries.Sequence name="Footage" durationInFrames={240}>
        <Footage presenterName={presenterName} presenterRole={presenterRole} />
      </TransitionSeries.Sequence>
      <TransitionSeries.Transition
        presentation={fade()}
        timing={linearTiming({ durationInFrames: 15 })}
      />
      <TransitionSeries.Sequence name="Outro" durationInFrames={180}>
        <Outro />
      </TransitionSeries.Sequence>
    </TransitionSeries>
  );
};
