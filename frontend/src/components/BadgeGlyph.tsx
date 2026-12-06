import React from 'react';
import {
  BookIcon,
  ClockIcon,
  CrownIcon,
  FlameIcon,
  LibraryIcon,
  MoonIcon,
  StarIcon,
  TrendingIcon,
} from './Icon';

/** Render a badge by its icon key (matches the `icon` column in the badges table). */
export function BadgeGlyph({
  icon,
  color,
  size = 22,
}: {
  icon: string;
  color: string;
  size?: number;
}) {
  switch (icon) {
    case 'flame':
      return <FlameIcon size={size} color={color} />;
    case 'library':
      return <LibraryIcon size={size} color={color} />;
    case 'moon':
      return <MoonIcon size={size} color={color} />;
    case 'crown':
      return <CrownIcon size={size} color={color} />;
    case 'book':
      return <BookIcon size={size} color={color} />;
    case 'clock':
      return <ClockIcon size={size} color={color} />;
    case 'trending':
      return <TrendingIcon size={size} color={color} />;
    default:
      return <StarIcon size={size} color={color} />;
  }
}

/** Accent color per badge rarity. */
export function rarityColor(rarity: string): string {
  switch (rarity) {
    case 'legendary':
      return '#F4C542';
    case 'epic':
      return '#8B7CFF';
    case 'rare':
      return '#B08968';
    default:
      return '#8A7A6B';
  }
}

/** Pastel tile background per badge rarity. */
export function rarityBg(rarity: string): string {
  switch (rarity) {
    case 'legendary':
      return 'rgba(244,197,66,0.14)';
    case 'epic':
      return 'rgba(139,124,255,0.14)';
    case 'rare':
      return 'rgba(176,137,104,0.14)';
    default:
      return 'rgba(138,122,107,0.12)';
  }
}
