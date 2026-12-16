// Simple vector tyre: rubber, tread blocks, alloy rim with 5 spokes.
export const Tyre: React.FC<{ size: number }> = ({ size }) => {
  const treads = Array.from({ length: 36 }, (_, i) => i * 10);
  const spokes = [0, 72, 144, 216, 288];

  return (
    <svg width={size} height={size} viewBox="0 0 200 200">
      <defs>
        <radialGradient id="rubber" cx="50%" cy="50%" r="50%">
          <stop offset="70%" stopColor="#1A1D24" />
          <stop offset="100%" stopColor="#07080B" />
        </radialGradient>
        <linearGradient id="rim" x1="0" y1="0" x2="1" y2="1">
          <stop offset="0%" stopColor="#F2F5FA" />
          <stop offset="50%" stopColor="#9AA4B5" />
          <stop offset="100%" stopColor="#E3E8F0" />
        </linearGradient>
      </defs>
      <circle cx="100" cy="100" r="98" fill="url(#rubber)" />
      {treads.map((deg) => (
        <rect
          key={deg}
          x="97"
          y="2"
          width="6"
          height="12"
          rx="1.5"
          fill="#2B2F38"
          transform={`rotate(${deg} 100 100)`}
        />
      ))}
      <circle
        cx="100"
        cy="100"
        r="80"
        fill="none"
        stroke="#2B2F38"
        strokeWidth="2"
      />
      <circle cx="100" cy="100" r="58" fill="url(#rim)" />
      <circle cx="100" cy="100" r="50" fill="#1B2233" />
      {spokes.map((deg) => (
        <path
          key={deg}
          d="M94 100 L97 52 L103 52 L106 100 Z"
          fill="url(#rim)"
          transform={`rotate(${deg} 100 100)`}
        />
      ))}
      <circle cx="100" cy="100" r="14" fill="url(#rim)" />
      <circle cx="100" cy="100" r="6" fill="#E00000" />
    </svg>
  );
};
