import React from 'react';
import { Image, StyleSheet, Text, View, type StyleProp, type ViewStyle } from 'react-native';
import { LinearGradient } from 'expo-linear-gradient';
import { useTheme } from '../theme/ThemeContext';

interface AvatarProps {
  /** Username — used for the first-letter fallback. */
  name: string;
  /** Avatar source: a data URI, an http(s) URL, or null/empty for fallback. */
  avatar?: string | null;
  /** Circle diameter (default 88). */
  size?: number;
  /** Fallback gradient (default warm #B08968 → #FF6B6B, matching the design). */
  colors?: readonly [string, string];
  /** Disable the soft drop shadow (use for small avatars in headers). */
  shadow?: boolean;
  style?: StyleProp<ViewStyle>;
}

/**
 * Profile avatar.
 * - If the account has an avatar (data URI or URL) → shows the image.
 * - Otherwise → gradient circle with the username's first letter.
 */
export function Avatar({ name, avatar, size = 88, colors, shadow = true, style }: AvatarProps) {
  const { fonts } = useTheme();
  const radius = size / 2;
  const src = avatar && avatar.trim() !== '' ? avatar.trim() : null;

  if (src) {
    return (
      <View
        style={[
          { width: size, height: size, borderRadius: radius, overflow: 'hidden' },
          shadow ? styles.shadow : null,
          style,
        ]}
      >
        <Image source={{ uri: src }} style={styles.img} resizeMode="cover" />
      </View>
    );
  }

  const letter = (name || 'R').trim().charAt(0).toUpperCase();
  return (
    <LinearGradient
      colors={colors ?? (['#B08968', '#FF6B6B'] as [string, string])}
      style={[
        { width: size, height: size, borderRadius: radius },
        shadow ? styles.shadow : null,
        style,
      ]}
    >
      <View style={styles.center}>
        <Text style={[styles.letter, { fontFamily: fonts.heading, fontSize: Math.round(size * 0.4) }]}>
          {letter}
        </Text>
      </View>
    </LinearGradient>
  );
}

const styles = StyleSheet.create({
  center: { flex: 1, alignItems: 'center', justifyContent: 'center' },
  img: { width: '100%', height: '100%' },
  letter: { color: '#FFFFFF' },
  shadow: {
    shadowColor: '#B08968',
    shadowOpacity: 0.4,
    shadowRadius: 24,
    shadowOffset: { width: 0, height: 10 },
    elevation: 10,
  },
});
