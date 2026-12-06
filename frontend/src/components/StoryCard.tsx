import React from 'react';
import { Pressable, StyleSheet, Text, View, type StyleProp, type ViewStyle } from 'react-native';
import { useTheme } from '../theme/ThemeContext';
import { StarIcon, EyeIcon } from './Icon';
import { BookCover } from './BookCover';
import { formatCount } from '../utils/format';
import type { Story } from '../services/api';

interface StoryCardProps {
  story: Story;
  width?: number;
  onPress?: (story: Story) => void;
  onAuthorPress?: (story: Story) => void;
  style?: StyleProp<ViewStyle>;
}

/** Vertical story card used in rails and grids. */
export function StoryCard({ story, width = 122, onPress, onAuthorPress, style }: StoryCardProps) {
  const { colors, fonts } = useTheme();
  const coverH = Math.round(width * 1.45);

  return (
    <Pressable style={[styles.card, { width }, style]} onPress={() => onPress?.(story)}>
      <BookCover variant={story.cover} title={story.title} width={width} height={coverH} />
      <Text style={[styles.title, { color: colors.text, fontFamily: fonts.headingSemi }]} numberOfLines={2}>
        {story.title}
      </Text>
      <Pressable onPress={() => onAuthorPress?.(story)} hitSlop={6}>
        <Text style={[styles.author, { color: onAuthorPress ? colors.purple : colors.muted, fontFamily: fonts.bodyMedium }]} numberOfLines={1}>
          {story.author}
        </Text>
      </Pressable>
      <View style={styles.meta}>
        <View style={styles.metaItem}>
          <StarIcon size={13} color={colors.gold} />
          <Text style={[styles.metaText, { color: colors.muted, fontFamily: fonts.bodyMedium }]}>{story.rating}</Text>
        </View>
        <View style={styles.metaItem}>
          <EyeIcon size={13} color={colors.muted} strokeWidth={2} />
          <Text style={[styles.metaText, { color: colors.muted, fontFamily: fonts.bodyMedium }]}>
            {formatCount(story.views)}
          </Text>
        </View>
      </View>
    </Pressable>
  );
}

const styles = StyleSheet.create({
  card: {
    marginRight: 14,
  },
  title: {
    fontSize: 14,
    marginTop: 10,
    lineHeight: 18,
  },
  author: {
    fontSize: 12,
    marginTop: 2,
  },
  meta: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
    marginTop: 6,
  },
  metaItem: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 3,
  },
  metaText: {
    fontSize: 11,
  },
});
