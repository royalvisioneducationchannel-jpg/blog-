// Side-view vehicle silhouettes (viewBox 0 0 240 100).
const bodies: Record<string, string> = {
  car: "M10 70 L14 56 Q20 50 40 48 L70 30 Q80 24 100 24 L150 24 Q165 24 178 34 L198 48 Q222 50 228 58 L230 70 Z",
  suv: "M10 70 L12 46 Q14 40 26 38 L52 16 Q56 12 66 12 L176 12 Q186 12 192 20 L208 38 Q226 40 228 50 L230 70 Z",
  van: "M10 70 L10 30 Q10 14 26 12 L170 10 Q182 10 192 20 L214 42 Q228 46 230 56 L230 70 Z",
};

export const VehicleIcon: React.FC<{ kind: string }> = ({ kind }) => (
  <svg width={340} height={142} viewBox="0 0 240 100">
    <path d={bodies[kind]} fill="#FFFFFF" />
    {[60, 180].map((cx) => (
      <g key={cx}>
        <circle
          cx={cx}
          cy={72}
          r={20}
          fill="#111111"
          stroke="#FFFFFF"
          strokeWidth={4}
        />
        <circle cx={cx} cy={72} r={8} fill="#E00000" />
      </g>
    ))}
  </svg>
);
