import React, { useCallback, useState } from 'react';
import {
  ActivityIndicator,
  Pressable,
  RefreshControl,
  ScrollView,
  StyleSheet,
  Switch,
  Text,
  View,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useFocusEffect, useNavigation } from '@react-navigation/native';
import type { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { useTheme } from '../theme/ThemeContext';
import { useToast } from '../toast/ToastContext';
import { ProgressBar } from '../components/ProgressBar';
import { FlameIcon, CheckIcon, CrownIcon, ClockIcon } from '../components/Icon';
import {
  checkInStreak,
  fetchGamification,
  saveReadingGoal,
  type GamificationSummary,
} from '../services/api';
import type { RootStackParamList } from '../navigation/types';

const MINUTE_STEPS = [10, 15, 20, 30, 45, 60, 90];

export function ReadingGoalsScreen() {
  const { colors, fonts } = useTheme();
  const { showToast } = useToast();
  const navigation = useNavigation<NativeStackNavigationProp<RootStackParamList>>();

  const [data, setData] = useState<GamificationSummary | null>(null);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [saving, setSaving] = useState(false);

  const load = useCallback(
    async (mode: 'initial' | 'refresh' = 'initial') => {
      if (mode === 'refresh') {
        setRefreshing(true);
      } else {
        setLoading(true);
      }
      try {
        const res = await fetchGamification();
        setData(res.data);
      } catch (e) {
        showToast(e instanceof Error ? e.message : 'Could not load your goals', 'error');
      } finally {
        setLoading(false);
        setRefreshing(false);
      }
    },
    [showToast],
  );

  useFocusEffect(
    useCallback(() => {
      load('initial');
    }, [load]),
  );

  const setMinutes = async (minutes: number) => {
    if (saving) {
      return;
    }
    setSaving(true);
    try {
      const res = await saveReadingGoal({ daily_goal_minutes: minutes });
      setData((d) => (d ? { ...d, goal: res.data.goal, today: res.data.today } : d));
      showToast(`Daily goal set to ${res.data.goal.daily_goal_minutes} minutes`, 'success');
    } catch {
      showToast('Could not save your goal', 'error');
    } finally {
      setSaving(false);
    }
  };

  const toggleReminders = async (value: boolean) => {
    try {
      const res = await saveReadingGoal({ reminders: value });
      setData((d) => (d ? { ...d, goal: res.data.goal } : d));
    } catch {
      showToast('Could not update reminders', 'error');
    }
  };

  const checkIn = async () => {
    try {
      const res = await checkInStreak();
      setData((d) => (d ? { ...d, streak: res.data.streak, today: res.data.today } : d));
      showToast(res.data.streak.current_streak > 0 ? `Streak: ${res.data.streak.current_streak} days` : 'Checked in', 'success');
    } catch {
      showToast('Could not check in', 'error');
    }
  };

  if (loading && !data) {
    return (
      <SafeAreaView style={[styles.center, { backgroundColor: colors.bg }]}>
        <ActivityIndicator size="large" color={colors.purple} />
      </SafeAreaView>
    );
  }

  const today = data?.today;
  const streak = data?.streak;

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: colors.bg }]} edges={['top']}>
      <View style={styles.head}>
        <Pressable onPress={() => navigation.goBack()} hitSlop={10}>
          <Text style={[styles.back, { color: colors.purple, fontFamily: fonts.bodyMedium }]}>‹ Back</Text>
        </Pressable>
        <Text style={[styles.title, { color: colors.text, fontFamily: fonts.heading }]}>Reading goals</Text>
        <View style={{ width: 52 }} />
      </View>

      <ScrollView
        contentContainerStyle={styles.content}
        showsVerticalScrollIndicator={false}
        refreshControl={
          <RefreshControl refreshing={refreshing} onRefresh={() => load('refresh')} tintColor={colors.purple} />
        }
      >
        <View style={[styles.card, { backgroundColor: colors.card, borderColor: colors.border }]}>
          <View style={styles.cardHead}>
            <View style={[styles.icon, { backgroundColor: colors.chip }]}>
              <ClockIcon size={20} color={colors.purple} />
            </View>
            <View style={styles.flex}>
              <Text style={[styles.cardTitle, { color: colors.text, fontFamily: fonts.headingSemi }]}>Today</Text>
              <Text style={[styles.cardSub, { color: colors.muted, fontFamily: fonts.body }]}>
                {today?.minutes_read ?? 0} of {today?.goal_minutes ?? 0} minutes
              </Text>
            </View>
            {today?.goal_met && (
              <View style={[styles.doneChip, { backgroundColor: colors.chip }]}>
                <Text style={[styles.doneText, { color: colors.purple, fontFamily: fonts.bodySemi }]}>Goal met</Text>
              </View>
            )}
          </View>
          <ProgressBar progress={today?.minutes_progress ?? 0} height={9} />
          <Text style={[styles.hint, { color: colors.muted, fontFamily: fonts.body }]}>
            {today?.sessions ?? 0} reading {today?.sessions === 1 ? 'session' : 'sessions'} today
          </Text>
        </View>

        <Text style={[styles.section, { color: colors.muted, fontFamily: fonts.bodySemi }]}>DAILY GOAL</Text>
        <View style={[styles.card, { backgroundColor: colors.card, borderColor: colors.border }]}>
          <View style={styles.chipRow}>
            {MINUTE_STEPS.map((m) => {
              const active = (data?.goal.daily_goal_minutes ?? 20) === m;
              return (
                <Pressable
                  key={m}
                  onPress={() => setMinutes(m)}
                  style={[styles.chip, { backgroundColor: active ? colors.purple : colors.chip }]}
                >
                  <Text
                    style={[styles.chipText, { color: active ? colors.onPrimary : colors.muted, fontFamily: fonts.bodySemi }]}
                  >
                    {m} min
                  </Text>
                </Pressable>
              );
            })}
          </View>
          <View style={[styles.switchRow, { borderTopColor: colors.divider }]}>
            <Text style={[styles.switchLabel, { color: colors.text, fontFamily: fonts.bodyMedium }]}>
              Goal reminders
            </Text>
            <Switch
              value={!!data?.goal.reminders}
              onValueChange={toggleReminders}
              trackColor={{ true: colors.purple, false: colors.border }}
            />
          </View>
        </View>

        <Text style={[styles.section, { color: colors.muted, fontFamily: fonts.bodySemi }]}>STREAK</Text>
        <View style={[styles.card, { backgroundColor: colors.card, borderColor: colors.border }]}>
          <View style={styles.cardHead}>
            <View style={[styles.icon, { backgroundColor: colors.chip }]}>
              <FlameIcon size={20} color={colors.purple} />
            </View>
            <View style={styles.flex}>
              <Text style={[styles.cardTitle, { color: colors.text, fontFamily: fonts.headingSemi }]}>
                {streak?.current_streak ?? 0} day{streak?.current_streak === 1 ? '' : 's'}
              </Text>
              <Text style={[styles.cardSub, { color: colors.muted, fontFamily: fonts.body }]}>
                Longest: {streak?.longest_streak ?? 0} days
                {streak?.active_today ? ' · counted today' : ''}
              </Text>
            </View>
            {!streak?.active_today && (
              <Pressable style={[styles.smallBtn, { backgroundColor: colors.purple }]} onPress={checkIn}>
                <Text style={[styles.smallBtnText, { color: colors.onPrimary, fontFamily: fonts.bodySemi }]}>
                  Check in
                </Text>
              </Pressable>
            )}
          </View>
          <Text style={[styles.hint, { color: colors.muted, fontFamily: fonts.body }]}>
            Streaks advance automatically when you read. Points and streaks never block reading or publishing.
          </Text>
        </View>

        <Text style={[styles.section, { color: colors.muted, fontFamily: fonts.bodySemi }]}>MILESTONES</Text>
        {(data?.milestones ?? []).map((m) => (
          <View
            key={m.key}
            style={[styles.milestone, { backgroundColor: colors.card, borderColor: colors.border }]}
          >
            <View style={styles.milestoneTop}>
              <CheckIcon size={17} color={m.earned ? colors.purple : colors.muted} />
              <Text style={[styles.milestoneLabel, { color: colors.text, fontFamily: fonts.bodyMedium }]}>
                {m.label}
              </Text>
              <Text style={[styles.milestoneValue, { color: colors.muted, fontFamily: fonts.body }]}>
                {m.value}/{m.target}
              </Text>
            </View>
            <ProgressBar progress={m.progress} height={5} />
          </View>
        ))}

        <Pressable
          style={[styles.linkRow, { borderColor: colors.border }]}
          onPress={() => navigation.navigate('Badges')}
        >
          <CrownIcon size={17} color={colors.purple} />
          <Text style={[styles.linkText, { color: colors.text, fontFamily: fonts.bodyMedium }]}>Achievement badges</Text>
          <Text style={[styles.linkChevron, { color: colors.muted }]}>›</Text>
        </Pressable>

        <Pressable
          style={[styles.linkRow, { borderColor: colors.border }]}
          onPress={() => navigation.navigate('Challenges')}
        >
          <FlameIcon size={17} color={colors.purple} />
          <Text style={[styles.linkText, { color: colors.text, fontFamily: fonts.bodyMedium }]}>Reading challenges</Text>
          <Text style={[styles.linkChevron, { color: colors.muted }]}>›</Text>
        </Pressable>
      </ScrollView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1 },
  flex: { flex: 1 },
  center: { flex: 1, alignItems: 'center', justifyContent: 'center' },
  head: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: 20,
    paddingVertical: 12,
  },
  back: { fontSize: 14, width: 52 },
  title: { fontSize: 18 },
  content: { paddingHorizontal: 20, paddingBottom: 48, gap: 10 },
  card: { borderWidth: 1, borderRadius: 16, padding: 16, marginBottom: 4 },
  cardHead: { flexDirection: 'row', alignItems: 'center', gap: 12, marginBottom: 12 },
  icon: { width: 42, height: 42, borderRadius: 13, alignItems: 'center', justifyContent: 'center' },
  cardTitle: { fontSize: 16 },
  cardSub: { fontSize: 12.5, marginTop: 2 },
  doneChip: { paddingHorizontal: 11, paddingVertical: 5, borderRadius: 999 },
  doneText: { fontSize: 11 },
  hint: { fontSize: 11.5, marginTop: 10, lineHeight: 17 },
  section: { fontSize: 10.5, letterSpacing: 1.1, marginTop: 14, marginBottom: 2 },
  chipRow: { flexDirection: 'row', flexWrap: 'wrap', gap: 8 },
  chip: { paddingHorizontal: 14, paddingVertical: 9, borderRadius: 999 },
  chipText: { fontSize: 12.5 },
  switchRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    marginTop: 16,
    paddingTop: 14,
    borderTopWidth: 1,
  },
  switchLabel: { fontSize: 14 },
  smallBtn: { paddingHorizontal: 14, paddingVertical: 8, borderRadius: 10 },
  smallBtnText: { fontSize: 12 },
  milestone: { borderWidth: 1, borderRadius: 13, padding: 13 },
  milestoneTop: { flexDirection: 'row', alignItems: 'center', gap: 9, marginBottom: 9 },
  milestoneLabel: { flex: 1, fontSize: 13 },
  milestoneValue: { fontSize: 11.5 },
  linkRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 11,
    borderWidth: 1,
    borderRadius: 13,
    paddingHorizontal: 15,
    paddingVertical: 14,
    marginTop: 6,
  },
  linkText: { flex: 1, fontSize: 14 },
  linkChevron: { fontSize: 18 },
});
