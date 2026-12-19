import React, { useCallback, useState } from 'react';
import { ActivityIndicator, Pressable, ScrollView, StyleSheet, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useFocusEffect } from '@react-navigation/native';
import type { NativeStackScreenProps } from '@react-navigation/native-stack';
import { useTheme } from '../theme/ThemeContext';
import { ChevronLeftIcon } from '../components/Icon';
import { BadgeGlyph, rarityBg, rarityColor } from '../components/BadgeGlyph';
import { fetchProfileBadges, type Badge } from '../services/api';
import type { RootStackParamList } from '../navigation/types';

type Props = NativeStackScreenProps<RootStackParamList, 'Badges'>;

export function BadgesScreen({ navigation }: Props) {
  const { colors, fonts } = useTheme();
  const [badges, setBadges] = useState<Badge[] | null>(null);

  useFocusEffect(
    useCallback(() => {
      let active = true;
      fetchProfileBadges()
        .then((r) => {
          if (active) {
            setBadges(r.data);
          }
        })
        .catch(() => {
          if (active) {
            setBadges([]);
          }
        });
      return () => {
        active = false;
      };
    }, []),
  );

  const earned = badges?.filter((b) => b.earned).length ?? 0;
  const total = badges?.length ?? 0;
  const pct = total ? Math.round((earned / total) * 100) : 0;

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: colors.bg }]} edges={['top', 'bottom']}>
      <View style={styles.topBar}>
        <Pressable style={styles.topBtn} onPress={() => navigation.goBack()}>
          <ChevronLeftIcon size={24} color={colors.text} />
        </Pressable>
        <Text style={[styles.topTitle, { color: colors.text, fontFamily: fonts.bodySemi }]}>Badges</Text>
        <View style={styles.topBtn} />
      </View>

      {badges === null ? (
        <View style={styles.center}>
          <ActivityIndicator size="large" color={colors.purple} />
        </View>
      ) : (
        <ScrollView showsVerticalScrollIndicator={false} contentContainerStyle={styles.content}>
          <View style={styles.summary}>
            <Text style={[styles.summaryTitle, { color: colors.text, fontFamily: fonts.heading }]}>
              {earned} of {total} earned
            </Text>
            <Text style={[styles.summarySub, { color: colors.muted, fontFamily: fonts.body }]}>
              Keep reading to unlock more
            </Text>
            <View style={[styles.track, { backgroundColor: colors.chip }]}>
              <View style={[styles.fill, { width: `${pct}%`, backgroundColor: colors.purple }]} />
            </View>
          </View>

          <View style={styles.grid}>
            {badges.map((b) => {
              const isEarned = b.earned;
              return (
                <View
                  key={b.uuid}
                  style={[
                    styles.badgeCard,
                    { backgroundColor: colors.card, borderColor: colors.border, opacity: isEarned ? 1 : 0.55 },
                  ]}
                >
                  <View
                    style={[styles.iconTile, { backgroundColor: isEarned ? rarityBg(b.rarity) : 'rgba(138,122,107,0.1)' }]}
                  >
                    <BadgeGlyph icon={b.icon} color={isEarned ? rarityColor(b.rarity) : colors.muted} size={26} />
                  </View>
                  <Text style={[styles.name, { color: colors.text, fontFamily: fonts.bodySemi }]} numberOfLines={2}>
                    {b.name}
                  </Text>
                  <Text
                    style={[
                      styles.rarity,
                      { color: isEarned ? rarityColor(b.rarity) : colors.muted, fontFamily: fonts.bodyMedium },
                    ]}
                  >
                    {b.rarity.toUpperCase()}
                  </Text>
                  <Text style={[styles.desc, { color: colors.muted, fontFamily: fonts.body }]} numberOfLines={3}>
                    {b.description}
                  </Text>
                  <View
                    style={[styles.status, { backgroundColor: isEarned ? 'rgba(34,197,94,0.14)' : 'rgba(138,122,107,0.12)' }]}
                  >
                    <Text
                      style={[styles.statusText, { color: isEarned ? '#16A34A' : colors.muted, fontFamily: fonts.bodySemi }]}
                    >
                      {isEarned ? 'Earned' : 'Locked'}
                    </Text>
                  </View>
                </View>
              );
            })}
          </View>
        </ScrollView>
      )}
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1 },
  center: { flex: 1, alignItems: 'center', justifyContent: 'center' },
  topBar: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: 12,
    paddingVertical: 8,
  },
  topBtn: { width: 40, height: 40, alignItems: 'center', justifyContent: 'center' },
  topTitle: { fontSize: 15 },
  content: { paddingHorizontal: 22, paddingBottom: 40, paddingTop: 8 },
  summary: { alignItems: 'center', marginBottom: 20 },
  summaryTitle: { fontSize: 22 },
  summarySub: { fontSize: 13, marginTop: 4, marginBottom: 14 },
  track: { height: 6, borderRadius: 3, overflow: 'hidden', width: '70%' },
  fill: { height: '100%', borderRadius: 3 },
  grid: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    justifyContent: 'space-between',
    rowGap: 12,
  },
  badgeCard: {
    width: '48.5%',
    borderRadius: 18,
    borderWidth: 1,
    padding: 16,
    alignItems: 'center',
  },
  iconTile: {
    width: 56,
    height: 56,
    borderRadius: 16,
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 10,
  },
  name: { fontSize: 13, textAlign: 'center' },
  rarity: { fontSize: 10, marginTop: 3, letterSpacing: 0.5 },
  desc: { fontSize: 11, textAlign: 'center', marginTop: 6, lineHeight: 16 },
  status: {
    marginTop: 10,
    borderRadius: 999,
    paddingHorizontal: 12,
    paddingVertical: 4,
  },
  statusText: { fontSize: 11 },
});
