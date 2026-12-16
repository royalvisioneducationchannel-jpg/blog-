import { loadFont as loadCinzel } from "@remotion/google-fonts/Cinzel";
import { loadFont as loadMontserrat } from "@remotion/google-fonts/Montserrat";

// BS Alliance brand (bsalliance.co.uk): navy #082D59 / #041C39, gold #D39B1F / #B67F0E.
export const headingFont = loadMontserrat("normal", {
  weights: ["500", "700", "800", "900"],
  subsets: ["latin"],
}).fontFamily;
export const serifFont = loadCinzel("normal", {
  weights: ["600", "700"],
  subsets: ["latin"],
}).fontFamily;

export type Company = {
  index: string;
  name: string;
  sector: string;
  tagline: string;
  services: string[];
  phone: string;
  website: string;
  logo: string;
  media: { type: "video" | "image"; src: string };
  primary: string;
  dark: string;
};

// Content taken from each company's own website (December 2026).
export const companies: Company[] = [
  {
    index: "01",
    name: "ZNS TYRES",
    sector: "Tyres & Vehicle Support",
    tagline: "Quality tyres. Reliable service.",
    services: [
      "Tyre Fitting",
      "Puncture Repair",
      "Wheel Alignment",
      "Quality Tyres",
    ],
    phone: "01908 991123",
    website: "znstyres.com",
    logo: "zns.png",
    media: { type: "image", src: "zns.jpg" },
    primary: "#E00000",
    dark: "#151515",
  },
  {
    index: "02",
    name: "SAKS AUTO WORLD",
    sector: "Professional Automotive Services",
    tagline: "15+ years of automotive expertise.",
    services: [
      "MOT & Servicing",
      "Diagnostics",
      "Brakes & Clutches",
      "Body Repairs",
    ],
    phone: "01908 991123",
    website: "saksautoworld.com",
    logo: "saksauto.jpg",
    media: { type: "video", src: "saks-car.mp4" },
    primary: "#E9021E",
    dark: "#2A0306",
  },
  {
    index: "03",
    name: "WORLDS VEG LTD",
    sector: "Fresh Produce Wholesale",
    tagline: "Fresh produce, delivered for business.",
    services: [
      "Retail Shops",
      "Restaurants",
      "Takeaways",
      "Schools & Businesses",
    ],
    phone: "01908 025518",
    website: "worldsveg.com",
    logo: "worldsveg.jpg",
    media: { type: "image", src: "worldsveg.jpg" },
    primary: "#087638",
    dark: "#06140B",
  },
  {
    index: "04",
    name: "HOPEFUL WELFARE FOUNDATION",
    sector: "Charity & Community",
    tagline: "Keep hope alive.",
    services: [
      "Child Education",
      "Healthy Food",
      "Medical Care",
      "Emergency Support",
    ],
    phone: "0800 124 4644",
    website: "hopefulwelfare.org",
    logo: "hopeful.png",
    media: { type: "video", src: "hopeful.mp4" },
    primary: "#52B848",
    dark: "#04382F",
  },
  {
    index: "05",
    name: "IK AUTOMOTIVE",
    sector: "Complete Vehicle Care & Repairs",
    tagline: "Professional car care. Done right.",
    services: [
      "Car Servicing",
      "Body Repairs",
      "Brakes & Clutches",
      "Air Conditioning",
    ],
    phone: "01908 732007",
    website: "ikautomotive.co.uk",
    logo: "ikautomotive.jpeg",
    media: { type: "image", src: "ik.jpg" },
    primary: "#00985B",
    dark: "#080A0B",
  },
  {
    index: "06",
    name: "BTECH",
    sector: "Technology & Business Solutions",
    tagline: "Smart restaurant management, built for you.",
    services: [
      "Online Ordering",
      "Reservations",
      "Kitchen Workflow",
      "QR Ordering",
    ],
    phone: "",
    website: "bttechnologies.org",
    logo: "btech.jpeg",
    media: { type: "image", src: "btech.jpg" },
    primary: "#D29416",
    dark: "#061B35",
  },
  {
    index: "07",
    name: "BIZTRACK",
    sector: "Complete Business Management Platform",
    tagline: "All-in-one ERP: grow faster, work smarter.",
    services: ["CRM & Sales", "Projects", "Inventory & POS", "Analytics"],
    phone: "",
    website: "biztrack.uk",
    logo: "biztrack.png",
    media: { type: "video", src: "biztrack.mp4" },
    primary: "#12A89B",
    dark: "#072B3A",
  },
  {
    index: "08",
    name: "LONDON CARPET CLEAN",
    sector: "Professional Carpet Cleaning",
    tagline: "Cleaner. Fresher. Across London.",
    services: [
      "Carpet Cleaning",
      "Upholstery",
      "Rugs & Mattresses",
      "Stain Removal",
    ],
    phone: "07861 900338",
    website: "londoncarpetclean.co.uk",
    logo: "carpet.jpeg",
    media: { type: "image", src: "carpet.jpg" },
    primary: "#15983B",
    dark: "#06254D",
  },
];
