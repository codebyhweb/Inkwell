import React, { useCallback, useState } from 'react';
import { ActivityIndicator, Pressable, ScrollView, StyleSheet, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useFocusEffect } from '@react-navigation/native';
import type { NativeStackScreenProps } from '@react-navigation/native-stack';
import { useTheme } from '../theme/ThemeContext';
import { useToast } from '../toast/ToastContext';
import {
  BookIcon,
  ChevronLeftIcon,
  ClockIcon,
  FlameIcon,
  LibraryIcon,
  TrendingIcon,
} from '../components/Icon';
import { fetchChallenges, joinChallenge, type Challenge, type ChallengesResult } from '../services/api';
import type { RootStackParamList } from '../navigation/types';

type Props = NativeStackScreenProps<RootStackParamList, 'Challenges'>;

function ChallengeGlyph({ icon, size = 22 }: { icon: string; size?: number }) {
  const { colors } = useTheme();
  switch (icon) {
    case 'flame':
      return <FlameIcon size={size} color={colors.gold} />;
    case 'library':
      return <LibraryIcon size={size} color={colors.purple} />;
    case 'clock':
      return <ClockIcon size={size} color={colors.purple} />;
    case 'trending':
      return <TrendingIcon size={size} color={colors.gold} />;
    default:
      return <BookIcon size={size} color={colors.purple} />;
  }
}

export function ChallengesScreen({ navigation }: Props) {
  const { colors, fonts } = useTheme();
  const { showToast } = useToast();
  const [data, setData] = useState<ChallengesResult | null>(null);
  const [busy, setBusy] = useState<string | null>(null);

  const load = useCallback(async () => {
    try {
      const res = await fetchChallenges();
      setData(res.data);
    } catch {
      setData({ active: [], all: [] });
    }
  }, []);

  useFocusEffect(
    useCallback(() => {
      load();
    }, [load]),
  );

  const onJoin = async (c: Challenge) => {
    if (busy) {
      return;
    }
    setBusy(c.uuid);
    try {
      const res = await joinChallenge(c.uuid);
      setData(res.data);
      showToast(`Joined "${c.title}"`, 'success');
    } catch {
      showToast('Could not join this challenge', 'error');
    } finally {
      setBusy(null);
    }
  };

  const all = data?.all ?? [];
  const active = data?.active ?? [];

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: colors.bg }]} edges={['top', 'bottom']}>
      <View style={styles.topBar}>
        <Pressable style={styles.topBtn} onPress={() => navigation.goBack()}>
          <ChevronLeftIcon size={24} color={colors.text} />
        </Pressable>
        <Text style={[styles.topTitle, { color: colors.text, fontFamily: fonts.bodySemi }]}>Challenges</Text>
        <View style={styles.topBtn} />
      </View>

      {data === null ? (
        <View style={styles.center}>
          <ActivityIndicator size="large" color={colors.purple} />
        </View>
      ) : (
        <ScrollView showsVerticalScrollIndicator={false} contentContainerStyle={styles.content}>
          <Text style={[styles.intro, { color: colors.muted, fontFamily: fonts.body }]}>
            {active.length > 0
              ? `You are in ${active.length} ${active.length === 1 ? 'challenge' : 'challenges'}. Progress updates as you read.`
              : 'Join a challenge and track your progress as you read.'}
          </Text>

          {all.map((c) => {
            const pct = Math.max(0, Math.min(100, c.percent));
            return (
              <View
                key={c.uuid}
                style={[styles.card, { backgroundColor: colors.card, borderColor: colors.border }]}
              >
                <View style={styles.cardHead}>
                  <View style={[styles.iconTile, { backgroundColor: colors.chip }]}>
                    <ChallengeGlyph icon={c.icon} />
                  </View>
                  <View style={styles.cardHeadText}>
                    <Text style={[styles.cardTitle, { color: colors.text, fontFamily: fonts.headingSemi }]}>
                      {c.title}
                    </Text>
                    <Text style={[styles.cardMeta, { color: colors.muted, fontFamily: fonts.body }]}>
                      {c.completed
                        ? 'Completed'
                        : `${c.days_left} day${c.days_left === 1 ? '' : 's'} left`}
                      {` · ${c.participants_count} joined`}
                    </Text>
                  </View>
                  {c.completed && (
                    <Text style={[styles.doneTag, { color: colors.gold, fontFamily: fonts.bodySemi }]}>Done</Text>
                  )}
                </View>

                <Text style={[styles.cardBody, { color: colors.muted, fontFamily: fonts.body }]}>
                  {c.description}
                </Text>

                {c.joined ? (
                  <>
                    <View style={styles.progressRow}>
                      <Text style={[styles.progressText, { color: colors.text, fontFamily: fonts.bodyMedium }]}>
                        {c.progress} / {c.target} {c.unit}
                      </Text>
                      <Text style={[styles.progressPct, { color: colors.purple, fontFamily: fonts.bodySemi }]}>
                        {pct}%
                      </Text>
                    </View>
                    <View style={[styles.track, { backgroundColor: colors.chip }]}>
                      <View
                        style={[
                          styles.fill,
                          { width: `${pct}%`, backgroundColor: c.completed ? colors.gold : colors.purple },
                        ]}
                      />
                    </View>
                  </>
                ) : (
                  <Pressable
                    style={[
                      styles.joinBtn,
                      { borderColor: colors.purple, opacity: busy === c.uuid ? 0.6 : 1 },
                    ]}
                    onPress={() => onJoin(c)}
                    disabled={busy === c.uuid}
                  >
                    <Text style={[styles.joinText, { color: colors.purple, fontFamily: fonts.bodySemi }]}>
                      {busy === c.uuid ? 'Joining…' : 'Join challenge'}
                    </Text>
                  </Pressable>
                )}
              </View>
            );
          })}

          {all.length === 0 && (
            <Text style={[styles.intro, { color: colors.muted, fontFamily: fonts.body }]}>
              No challenges are running right now.
            </Text>
          )}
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
    paddingVertical: 6,
  },
  topBtn: { width: 40, height: 40, alignItems: 'center', justifyContent: 'center' },
  topTitle: { fontSize: 16 },
  content: { paddingHorizontal: 20, paddingBottom: 40, gap: 14 },
  intro: { fontSize: 13, lineHeight: 20, marginTop: 4, marginBottom: 2 },
  card: { borderWidth: 1, borderRadius: 18, padding: 16, gap: 12 },
  cardHead: { flexDirection: 'row', alignItems: 'center', gap: 12 },
  iconTile: { width: 42, height: 42, borderRadius: 13, alignItems: 'center', justifyContent: 'center' },
  cardHeadText: { flex: 1 },
  cardTitle: { fontSize: 15 },
  cardMeta: { fontSize: 11, marginTop: 3 },
  doneTag: { fontSize: 12 },
  cardBody: { fontSize: 13, lineHeight: 20 },
  progressRow: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between' },
  progressText: { fontSize: 13 },
  progressPct: { fontSize: 13 },
  track: { height: 8, borderRadius: 999, overflow: 'hidden' },
  fill: { height: 8, borderRadius: 999 },
  joinBtn: {
    borderWidth: 1,
    borderRadius: 12,
    paddingVertical: 11,
    alignItems: 'center',
  },
  joinText: { fontSize: 13 },
});
