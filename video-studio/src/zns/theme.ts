import { loadFont as loadBarlow } from "@remotion/google-fonts/BarlowCondensed";
import { loadFont as loadInter } from "@remotion/google-fonts/Inter";

// Display font for big headings, Inter for body copy.
// Palette (inline in scenes): navy #050B1F, deep blue #0B1A3F, electric blue #2F6BFF, white tiles.
export const { fontFamily: displayFont } = loadBarlow("italic", {
  weights: ["700", "800"],
  subsets: ["latin"],
});
export const { fontFamily: bodyFont } = loadInter("normal", {
  weights: ["400", "600", "700"],
  subsets: ["latin"],
});
