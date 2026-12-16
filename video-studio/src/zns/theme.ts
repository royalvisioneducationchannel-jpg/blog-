import { loadFont as loadBarlow } from "@remotion/google-fonts/BarlowCondensed";
import { loadFont as loadOutfit } from "@remotion/google-fonts/Outfit";

// ZNS Tyres brand (from znstyres.com): red #E00000, dark red #B80000,
// charcoal #151515, near-black #0A0A0A, white. Site body font is Outfit.
export const displayFont = loadBarlow("italic", {
  weights: ["800", "900"],
  subsets: ["latin"],
}).fontFamily;
export const bodyFont = loadOutfit("normal", {
  weights: ["400", "600", "800"],
  subsets: ["latin"],
}).fontFamily;

export type Brand = { name: string; logo: string };
