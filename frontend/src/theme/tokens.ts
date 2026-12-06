/** Readora design tokens — faithfully ported from the approved UI mockup. */

export interface ThemeColors {
  bg: string;
  card: string;
  text: string;
  muted: string;
  border: string;
  divider: string;
  purple: string;
  lav: string;
  coral: string;
  gold: string;
  chip: string;
  success: string;
  onPrimary: string;
}

export const lightColors: ThemeColors = {
  bg: '#FAF6F1',
  card: '#FFFFFF',
  text: '#2B211A',
  muted: '#8A7A6B',
  border: '#E8DFD5',
  divider: '#F3EDE5',
  purple: '#6F4E37',
  lav: '#B08968',
  coral: '#FF6B6B',
  gold: '#F4C542',
  chip: '#F3EDE5',
  success: '#22C55E',
  onPrimary: '#FFFFFF',
};

export const darkColors: ThemeColors = {
  bg: '#0B1020',
  card: '#151C2E',
  text: '#FFFFFF',
  muted: '#A1A1AA',
  border: '#2C3447',
  divider: '#1C2438',
  purple: '#A6795C',
  lav: '#B08968',
  coral: '#FF6B6B',
  gold: '#F4C542',
  chip: '#1C2438',
  success: '#22C55E',
  onPrimary: '#FFFFFF',
};

/** Gradient pairs used for book covers. */
export const coverGradients = {
  purple: ['#6F4E37', '#B08968'],
  coral: ['#C97B5A', '#E0A96D'],
  blue: ['#4E342E', '#8D6E63'],
  green: ['#7A6A53', '#A98E6B'],
  rose: ['#A0522D', '#C68863'],
  dark: ['#3E2723', '#6F4E37'],
  amber: ['#B5651D', '#E0A96D'],
  teal: ['#5D4037', '#9C7A5B'],
} as const;

export type CoverVariant = keyof typeof coverGradients;

/** Font families (loaded from @expo-google-fonts). */
export const fonts = {
  heading: 'Poppins_700Bold',
  headingSemi: 'Poppins_600SemiBold',
  body: 'Inter_400Regular',
  bodyMedium: 'Inter_500Medium',
  bodySemi: 'Inter_600SemiBold',
  serif: 'Lora_400Regular',
  serifItalic: 'Lora_400Regular_Italic',
  serifMedium: 'Lora_500Medium',
  serifBold: 'Lora_700Bold',
  serifAlt: 'Merriweather_400Regular',
  serifAltBold: 'Merriweather_700Bold',
} as const;

export type AppFonts = typeof fonts;

/** Reader themes (used by the Reader screen). */
export interface ReaderTheme {
  bg: string;
  text: string;
  label: string;
}

export const readerThemes = {
  light: { bg: '#FFFFFF', text: '#2B211A', label: 'Light' },
  sepia: { bg: '#F4ECD8', text: '#5B4636', label: 'Sepia' },
  dark: { bg: '#151C2E', text: '#E8E8EC', label: 'Dark' },
} as const;

export type ReaderThemeName = keyof typeof readerThemes;
