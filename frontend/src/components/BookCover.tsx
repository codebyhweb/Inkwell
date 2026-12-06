import React, { useEffect, useRef } from 'react';
import { Animated, Image, StyleSheet, Text, View, type StyleProp, type ViewStyle } from 'react-native';
import { LinearGradient } from 'expo-linear-gradient';
import { coverGradients, fonts, type CoverVariant } from '../theme/tokens';
import { useTheme } from '../theme/ThemeContext';

interface BookCoverProps {
  /** Cover gradient key, OR an image URL/path when the story has a real cover. */
  variant?: CoverVariant | string;
  title?: string;
  width?: number;
  height?: number;
  rounded?: number;
  floating?: boolean;
  style?: StyleProp<ViewStyle>;
}

/**
 * Gradient book cover with a subtle spine, matching the approved mockup.
 * When `floating` is true it gently bobs (used on the onboarding screen).
 */
export function BookCover({
  variant = 'purple',
  title,
  width = 130,
  height = 180,
  rounded = 16,
  floating = false,
  style,
}: BookCoverProps) {
  // If `variant` isn't a known gradient key, treat it as a real cover image.
  const hasImage = typeof variant === 'string' && !(variant in coverGradients);
  const colors = !hasImage
    ? coverGradients[(variant ?? 'purple') as CoverVariant] ?? coverGradients.purple
    : coverGradients.purple;
  const float = useRef(new Animated.Value(0)).current;
  // Scale type with cover size so tiny covers (Continue Reading) stay readable.
  const pad = Math.max(8, Math.min(18, width * 0.14));
  const titleSize = Math.max(10, Math.min(17, width * 0.13));
  const captionSize = Math.max(8, Math.min(12, width * 0.09));
  const imgTitleSize = Math.max(10, Math.min(15, width * 0.11));

  useEffect(() => {
    if (!floating) return;
    const loop = Animated.loop(
      Animated.sequence([
        Animated.timing(float, { toValue: 1, duration: 2200, useNativeDriver: true }),
        Animated.timing(float, { toValue: 0, duration: 2200, useNativeDriver: true }),
      ]),
    );
    loop.start();
    return () => loop.stop();
  }, [floating, float]);

  const animatedStyle = floating
    ? {
        transform: [
          {
            translateY: float.interpolate({ inputRange: [0, 1], outputRange: [0, -10] }),
          },
        ],
      }
    : undefined;

  return (
    <Animated.View style={[styles.wrap, { width, height }, animatedStyle, style]}>
      {hasImage ? (
        <View style={[styles.imgWrap, { borderRadius: rounded }]}>
          <Image source={{ uri: variant }} style={styles.img} resizeMode="cover" />
          <LinearGradient colors={['transparent', 'rgba(0,0,0,0.68)']} style={styles.scrim} />
          {title ? (
            <View style={styles.imgTitleWrap}>
              <Text style={[styles.imgTitle, { fontSize: imgTitleSize, lineHeight: imgTitleSize * 1.2 }]} numberOfLines={4}>
                {title}
              </Text>
            </View>
          ) : null}
        </View>
      ) : (
        <LinearGradient colors={colors} style={[styles.grad, { borderRadius: rounded, padding: pad }]}>
          <View style={styles.spine} />
          <View style={styles.spineInner}>
            <Text style={[styles.caption, { fontSize: captionSize }]}>a story</Text>
            {title ? (
              <Text style={[styles.spineTitle, { fontSize: titleSize, lineHeight: titleSize * 1.2 }]} numberOfLines={4}>
                {title}
              </Text>
            ) : null}
          </View>
        </LinearGradient>
      )}
    </Animated.View>
  );
}

const styles = StyleSheet.create({
  wrap: {
    shadowColor: '#000',
    shadowOpacity: 0.35,
    shadowRadius: 14,
    shadowOffset: { width: 0, height: 10 },
    elevation: 8,
  },
  grad: {
    flex: 1,
    padding: 18,
    justifyContent: 'flex-end',
    overflow: 'hidden',
  },
  imgWrap: {
    flex: 1,
    overflow: 'hidden',
    backgroundColor: '#000',
  },
  img: {
    ...StyleSheet.absoluteFillObject,
  },
  scrim: {
    ...StyleSheet.absoluteFillObject,
  },
  imgTitleWrap: {
    position: 'absolute',
    left: 12,
    right: 12,
    bottom: 12,
  },
  imgTitle: {
    color: '#FFFFFF',
    fontFamily: fonts.heading,
  },
  spine: {
    position: 'absolute',
    top: 0,
    left: 24,
    width: 7,
    height: '34%',
    backgroundColor: 'rgba(255,255,255,0.5)',
    borderBottomLeftRadius: 4,
    borderBottomRightRadius: 4,
  },
  spineInner: {
    gap: 2,
  },
  caption: {
    color: 'rgba(255,255,255,0.85)',
    fontFamily: fonts.serifItalic,
  },
  spineTitle: {
    color: '#FFFFFF',
    fontFamily: fonts.heading,
  },
});
