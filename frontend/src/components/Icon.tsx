import React from 'react';
import Svg, { Circle, Path } from 'react-native-svg';

interface IconProps {
  size?: number;
  color?: string;
  strokeWidth?: number;
  filled?: boolean;
}

type Props = IconProps;

const defaults = (p: Props) => ({
  width: p.size ?? 24,
  height: p.size ?? 24,
  viewBox: '0 0 24 24',
  fill: 'none',
  stroke: p.color ?? '#000',
  strokeWidth: p.strokeWidth ?? 1.9,
  strokeLinecap: 'round' as const,
  strokeLinejoin: 'round' as const,
});

export function HomeIcon(p: Props) {
  return (
    <Svg {...defaults(p)}>
      <Path d="M3 10.5 12 3l9 7.5" />
      <Path d="M5 9.5V21h14V9.5" />
    </Svg>
  );
}

export function DiscoverIcon(p: Props) {
  return (
    <Svg {...defaults(p)}>
      <Circle cx={11} cy={11} r={7} />
      <Path d="m21 21-4.3-4.3" />
    </Svg>
  );
}

export function LibraryIcon(p: Props) {
  return (
    <Svg {...defaults(p)}>
      <Path d="M4 4h6v16H4z" />
      <Path d="M10 4h5l3 15-5 1z" />
    </Svg>
  );
}

export function WriteIcon(p: Props) {
  return (
    <Svg {...defaults(p)}>
      <Path d="M12 20h9" />
      <Path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z" />
    </Svg>
  );
}

export function ProfileIcon(p: Props) {
  return (
    <Svg {...defaults(p)}>
      <Circle cx={12} cy={8} r={4} />
      <Path d="M4 21c0-4 4-6 8-6s8 2 8 6" />
    </Svg>
  );
}

export function SearchIcon(p: Props) {
  return (
    <Svg {...defaults(p)}>
      <Circle cx={11} cy={11} r={7} />
      <Path d="m21 21-4.3-4.3" />
    </Svg>
  );
}

export function BellIcon(p: Props) {
  return (
    <Svg {...defaults(p)}>
      <Path d="M18 8a6 6 0 1 0-12 0c0 7-3 9-3 9h18s-3-2-3-9" />
      <Path d="M13.7 21a2 2 0 0 1-3.4 0" />
    </Svg>
  );
}

export function HeartIcon(p: Props) {
  const { filled } = p;
  return (
    <Svg
      {...defaults(p)}
      fill={filled ? (p.color ?? '#FF6B6B') : 'none'}
    >
      <Path d="M12 21s-7-4.5-9.5-8.5C.8 9.6 2.3 6 5.5 6 7.6 6 9 7.5 12 10c3-2.5 4.4-4 6.5-4 3.2 0 4.7 3.6 3 6.5C19 16.5 12 21 12 21z" />
    </Svg>
  );
}

export function StarIcon(p: Props) {
  // Filled by default (existing usage relies on it); `filled={false}` renders an outline.
  const filled = p.filled !== false;
  const c = p.color ?? '#F4C542';
  return (
    <Svg {...defaults(p)} fill={filled ? c : 'none'} stroke={filled ? 'none' : c} strokeWidth={filled ? 0 : 1.6}>
      <Path d="M12 2.5l2.9 5.9 6.6.9-4.8 4.6 1.2 6.5L12 17.5l-5.9 3.1 1.2-6.5L2.5 9.3l6.6-.9z" />
    </Svg>
  );
}

export function PlayIcon(p: Props) {
  return (
    <Svg {...defaults(p)}>
      <Path d="M6 4l14 8-14 8z" />
    </Svg>
  );
}

export function PauseIcon(p: Props) {
  return (
    <Svg {...defaults(p)}>
      <Path d="M7 5h3v14H7z" />
      <Path d="M14 5h3v14h-3z" />
    </Svg>
  );
}

export function ClockIcon(p: Props) {
  return (
    <Svg {...defaults(p)}>
      <Circle cx={12} cy={12} r={9} />
      <Path d="M12 7v5l3 2" />
    </Svg>
  );
}

export function EyeIcon(p: Props) {
  return (
    <Svg {...defaults(p)}>
      <Path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z" />
      <Circle cx={12} cy={12} r={3} />
    </Svg>
  );
}

export function EyeOffIcon(p: Props) {
  return (
    <Svg {...defaults(p)}>
      <Path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49" />
      <Path d="M14.084 14.158a3 3 0 0 1-4.242-4.242" />
      <Path d="M17.479 17.499a10.75 10.75 0 0 1-5.479 1.501c-7 0-11-8-11-8a18.5 18.5 0 0 1 5.06-5.94" />
      <Path d="m1 1 22 22" />
    </Svg>
  );
}

export function ChevronRightIcon(p: Props) {
  return (
    <Svg {...defaults(p)}>
      <Path d="m9 18 6-6-6-6" />
    </Svg>
  );
}

export function ChevronLeftIcon(p: Props) {
  return (
    <Svg {...defaults(p)}>
      <Path d="m15 18-6-6 6-6" />
    </Svg>
  );
}

export function CloseIcon(p: Props) {
  return (
    <Svg {...defaults(p)}>
      <Path d="M18 6 6 18" />
      <Path d="m6 6 12 12" />
    </Svg>
  );
}

export function SettingsIcon(p: Props) {
  return (
    <Svg {...defaults(p)}>
      <Circle cx={12} cy={12} r={3} />
      <Path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33h0a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51h0a1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v0a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z" />
    </Svg>
  );
}

export function BookmarkIcon(p: Props) {
  const { filled } = p;
  return (
    <Svg {...defaults(p)} fill={filled ? (p.color ?? '#000') : 'none'}>
      <Path d="M19 21l-7-4-7 4V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z" />
    </Svg>
  );
}

export function DownloadIcon(p: Props) {
  return (
    <Svg {...defaults(p)}>
      <Path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
      <Path d="M7 10l5 5 5-5" />
      <Path d="M12 15V3" />
    </Svg>
  );
}

export function CrownIcon(p: Props) {
  return (
    <Svg {...defaults(p)}>
      <Path d="M3 17h18M5 17 3 7l5 4 4-6 4 6 5-4-2 10z" />
    </Svg>
  );
}

export function MoonIcon(p: Props) {
  return (
    <Svg {...defaults(p)}>
      <Path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9z" />
    </Svg>
  );
}

export function SunIcon(p: Props) {
  return (
    <Svg {...defaults(p)}>
      <Circle cx={12} cy={12} r={4} />
      <Path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4" />
    </Svg>
  );
}

export function PlusIcon(p: Props) {
  return (
    <Svg {...defaults(p)}>
      <Path d="M12 5v14M5 12h14" />
    </Svg>
  );
}

export function TrendingIcon(p: Props) {
  return (
    <Svg {...defaults(p)}>
      <Path d="M23 6l-9.5 9.5-5-5L1 18" />
      <Path d="M17 6h6v6" />
    </Svg>
  );
}

export function BookIcon(p: Props) {
  return (
    <Svg {...defaults(p)}>
      <Path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z" />
      <Path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z" />
    </Svg>
  );
}

export function FlameIcon(p: Props) {
  return (
    <Svg {...defaults(p)}>
      <Path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z" />
    </Svg>
  );
}

export function CheckIcon(p: Props) {
  return (
    <Svg {...defaults(p)}>
      <Path d="M20 6 9 17l-5-5" />
    </Svg>
  );
}

export function AlertIcon(p: Props) {
  return (
    <Svg {...defaults(p)}>
      <Path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" />
      <Path d="M12 9v4" />
      <Path d="M12 17h.01" />
    </Svg>
  );
}

export function InfoIcon(p: Props) {
  return (
    <Svg {...defaults(p)}>
      <Circle cx={12} cy={12} r={10} />
      <Path d="M12 16v-4" />
      <Path d="M12 8h.01" />
    </Svg>
  );
}

export function MoreIcon(p: Props) {
  const { size = 24, color = '#000' } = p;
  return (
    <Svg width={size} height={size} viewBox="0 0 24 24" fill={color} stroke="none">
      <Circle cx="5" cy="12" r="1.6" />
      <Circle cx="12" cy="12" r="1.6" />
      <Circle cx="19" cy="12" r="1.6" />
    </Svg>
  );
}
