import { loadFont } from "@remotion/google-fonts/Poppins";

// Brand font for all scenes. Colors: navy #0B1A3A, royal blue #1D3B7A, gold #E8C468.
export const { fontFamily } = loadFont("normal", {
  weights: ["400", "600", "800"],
  subsets: ["latin"],
});
