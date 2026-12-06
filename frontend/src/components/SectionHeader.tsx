import React from 'react';
import { Pressable, StyleSheet, Text, View } from 'react-native';
import { useTheme } from '../theme/ThemeContext';
import { ChevronRightIcon } from './Icon';

interface SectionHeaderProps {
  title: string;
  onSeeAll?: () => void;
}

export function SectionHeader({ title, onSeeAll }: SectionHeaderProps) {
  const { colors, fonts } = useTheme();
  return (
    <View style={styles.row}>
      <Text style={[styles.title, { color: colors.text, fontFamily: fonts.headingSemi }]}>{title}</Text>
      {onSeeAll ? (
        <Pressable style={styles.seeAll} onPress={onSeeAll}>
          <Text style={[styles.seeAllText, { color: colors.muted, fontFamily: fonts.bodySemi }]}>See all</Text>
          <ChevronRightIcon size={15} color={colors.muted} strokeWidth={2.2} />
        </Pressable>
      ) : null}
    </View>
  );
}

const styles = StyleSheet.create({
  row: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    marginBottom: 14,
    paddingHorizontal: 22,
  },
  title: {
    fontSize: 19,
  },
  seeAll: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 2,
  },
  seeAllText: {
    fontSize: 13,
  },
});
