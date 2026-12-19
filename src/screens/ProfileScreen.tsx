import React, { useCallback, useState } from 'react';
import { Pressable, ScrollView, StyleSheet, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { LinearGradient } from 'expo-linear-gradient';
import { useFocusEffect, useNavigation } from '@react-navigation/native';
import type { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { useTheme } from '../theme/ThemeContext';
import { useAuth } from '../auth/AuthContext';
import { BookIcon, ChevronRightIcon, ClockIcon, FlameIcon, SettingsIcon } from '../components/Icon';import { BadgeGlyph, rarityBg, rarityColor } from '../components/BadgeGlyph';
import { Avatar } from '../components/Avatar';
import { fetchProfileBadges, fetchProfileStats, type Badge, type ReaderAccount, type ReaderStats } from '../services/api';
import { formatCount } from '../utils/format';
import type { RootStackParamList } from '../navigation/types';

function levelTitle(level: number): string {
  if (level >= 25) return 'Legendary Reader';
  if (level >= 15) return 'Master Storyteller';
  if (level >= 10) return 'Book Connoisseur';
  if (level >= 5) return 'Story Voyager';
  if (level >= 2) return 'Bookworm';
  return 'New Reader';
}

/** Total reading seconds → "318h" style shown in the design. */
function readHours(seconds: number): string {
  const h = Math.round(seconds / 3600);
  return h >= 1 ? `${h}h` : `${Math.max(1, Math.round(seconds / 60))}m`;
}

export function ProfileScreen() {
  const { colors, fonts } = useTheme();
  const navigation = useNavigation<NativeStackNavigationProp<RootStackParamList>>();
  const { account } = useAuth();
  const [stats, setStats] = useState<ReaderStats | null>(null);
  const [badges, setBadges] = useState<Badge[]>([]);

  useFocusEffect(
    useCallback(() => {
      let active = true;
      fetchProfileStats()
        .then((r) => {
          if (active) {
            setStats(r.data);
          }
        })
        .catch(() => {});
      fetchProfileBadges()
        .then((r) => {
          if (active) {
            setBadges(r.data);
          }
        })
        .catch(() => {});
      return () => {
        active = false;
      };
    }, []),
  );

  const reader = account as ReaderAccount | null;
  const displayName = reader?.username ?? 'Reader';
  const handle = `@${displayName}`;
  const bio = reader?.bio ?? 'No bio yet.';
  const level = reader?.level ?? 1;
  const xp = reader?.xp ?? 0;

  const follows = [
    { value: formatCount(stats?.followers_count ?? 0), label: 'Followers' },
    { value: formatCount(stats?.following_count ?? 0), label: 'Following' },
    { value: String(stats?.books_read ?? 0), label: 'Stories read' },
  ];

  const readerStats = [
    { value: String(stats?.books_read ?? 0), label: 'Books read', color: colors.purple },
    {
      value: readHours(stats?.reading_seconds ?? reader?.total_reading_seconds ?? 0),
      label: 'Reading time',
      color: colors.coral,
    },
    { value: String(stats?.day_streak ?? reader?.streak ?? 0), label: 'Day streak', color: colors.gold },
    { value: formatCount(stats?.words_read ?? 0), label: 'Words read', color: colors.lav },
  ];

  const shownBadges = [...badges].sort((a, b) => Number(b.earned) - Number(a.earned)).slice(0, 4);

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: colors.bg }]} edges={['top']}>
      <ScrollView showsVerticalScrollIndicator={false} contentContainerStyle={styles.content}>
        {/* Settings button — in normal flow so it's always tappable */}
        <View style={styles.topRow}>
          <Pressable
            style={[styles.gear, { backgroundColor: colors.card }]}
            onPress={() => navigation.navigate('Settings')}
            hitSlop={10}
            accessibilityLabel="Settings"
          >
            <SettingsIcon size={20} color={colors.text} />
          </Pressable>
        </View>

        {/* Header */}
        <View style={styles.header}>
          <Avatar name={displayName} avatar={reader?.avatar} size={88} style={styles.headerAvatar} />
          <Text style={[styles.name, { color: colors.text, fontFamily: fonts.heading }]}>{displayName}</Text>
          <Text style={[styles.handle, { color: colors.muted, fontFamily: fonts.body }]}>{handle}</Text>
          <Text style={[styles.bio, { color: colors.muted, fontFamily: fonts.body }]}>{bio}</Text>
          <View style={styles.follows}>
            {follows.map((f) => (
              <View key={f.label} style={styles.followItem}>
                <Text style={[styles.followValue, { color: colors.text, fontFamily: fonts.heading }]}>{f.value}</Text>
                <Text style={[styles.followLabel, { color: colors.muted, fontFamily: fonts.body }]}>{f.label}</Text>
              </View>
            ))}
          </View>
          <Pressable
            style={[styles.editBtn, { borderColor: colors.border, backgroundColor: colors.card }]}
            onPress={() => navigation.navigate('EditProfile')}
          >
            <Text style={[styles.editBtnText, { color: colors.text, fontFamily: fonts.bodyMedium }]}>Edit profile</Text>
          </Pressable>
        </View>

        {/* Level card */}
        <View style={styles.levelWrap}>
          <LinearGradient colors={[colors.purple, colors.lav]} style={styles.levelCard}>
            <View style={styles.levelLeft}>
              <View style={styles.levelCircle}>
                <Text style={styles.levelCircleText}>Lv {level}</Text>
              </View>
              <View>
                <Text style={styles.levelTitle}>{levelTitle(level)}</Text>
                <Text style={styles.levelSub}>{xp.toLocaleString()} XP</Text>
              </View>
            </View>
            <ChevronRightIcon size={18} color="rgba(255,255,255,0.85)" />
          </LinearGradient>
        </View>

        {/* Reading stats */}
        <View style={styles.section}>
          <View style={styles.sectionHead}>
            <Text style={[styles.sectionTitle, styles.sectionTitleInline, { color: colors.text, fontFamily: fonts.headingSemi }]}>
              Reading stats
            </Text>
            <Pressable onPress={() => navigation.navigate('History')} hitSlop={6}>
              <View style={styles.seeAll}>
                <Text style={[styles.seeAllText, { color: colors.purple, fontFamily: fonts.bodyMedium }]}>See all</Text>
                <ChevronRightIcon size={16} color={colors.purple} />
              </View>
            </Pressable>
          </View>
          <View style={styles.statsGrid}>
            {readerStats.map((s) => (
              <View key={s.label} style={[styles.statCard, { backgroundColor: colors.card, borderColor: colors.border }]}>
                <Text style={[styles.statValue, { color: s.color, fontFamily: fonts.heading }]}>{s.value}</Text>
                <Text style={[styles.statLabel, { color: colors.muted, fontFamily: fonts.body }]}>{s.label}</Text>
              </View>
            ))}
          </View>
        </View>

        {/* Badges */}
        <View style={styles.section}>
          <View style={styles.sectionHead}>
            <Text style={[styles.sectionTitle, styles.sectionTitleInline, { color: colors.text, fontFamily: fonts.headingSemi }]}>
              Badges
            </Text>
            <Pressable onPress={() => navigation.navigate('Badges')} hitSlop={6}>
              <View style={styles.seeAll}>
                <Text style={[styles.seeAllText, { color: colors.purple, fontFamily: fonts.bodyMedium }]}>See all</Text>
                <ChevronRightIcon size={16} color={colors.purple} />
              </View>
            </Pressable>
          </View>
          <Pressable style={styles.badgeRow} onPress={() => navigation.navigate('Badges')}>
            {shownBadges.length === 0 ? (
              <Text style={[styles.emptyBadges, { color: colors.muted, fontFamily: fonts.body }]}>No badges yet.</Text>
            ) : (
              shownBadges.map((b) => (
                <View key={b.uuid} style={styles.badgeItem}>
                  <View
                    style={[styles.badgeIcon, { backgroundColor: b.earned ? rarityBg(b.rarity) : 'rgba(138,122,107,0.1)' }]}
                  >
                    <BadgeGlyph icon={b.icon} color={b.earned ? rarityColor(b.rarity) : colors.muted} />
                  </View>
                  <Text style={[styles.badgeName, { color: colors.muted, fontFamily: fonts.body }]} numberOfLines={2}>
                    {b.name}
                  </Text>
                </View>
              ))
            )}
          </Pressable>
        </View>

        {/* Reading goals */}
        <Pressable
          style={[styles.challengeCard, { backgroundColor: colors.card, borderColor: colors.border }]}
          onPress={() => navigation.navigate('ReadingGoals')}
        >
          <View style={[styles.challengeIcon, { backgroundColor: colors.chip }]}>
            <ClockIcon size={22} color={colors.purple} />
          </View>
          <View style={styles.challengeText}>
            <Text style={[styles.challengeTitle, { color: colors.text, fontFamily: fonts.headingSemi }]}>
              Reading goals &amp; streak
            </Text>
            <Text style={[styles.challengeSub, { color: colors.muted, fontFamily: fonts.body }]}>
              Set a daily goal and keep your streak
            </Text>
          </View>
          <ChevronRightIcon size={18} color={colors.muted} />
        </Pressable>

        {/* Challenges */}
        <Pressable
          style={[styles.challengeCard, { backgroundColor: colors.card, borderColor: colors.border }]}
          onPress={() => navigation.navigate('Challenges')}
        >
          <View style={[styles.challengeIcon, { backgroundColor: colors.chip }]}>
            <FlameIcon size={22} color={colors.gold} />
          </View>
          <View style={styles.challengeText}>
            <Text style={[styles.challengeTitle, { color: colors.text, fontFamily: fonts.headingSemi }]}>
              Reading challenges
            </Text>
            <Text style={[styles.challengeSub, { color: colors.muted, fontFamily: fonts.body }]}>
              Join a challenge and track your progress
            </Text>
          </View>
          <ChevronRightIcon size={18} color={colors.muted} />
        </Pressable>

        <Pressable
          style={[styles.challengeCard, { backgroundColor: colors.card, borderColor: colors.border }]}
          onPress={() => navigation.navigate('Clubs')}
        >
          <View style={[styles.challengeIcon, { backgroundColor: colors.chip }]}>
            <BookIcon size={22} color={colors.purple} />
          </View>
          <View style={styles.challengeText}>
            <Text style={[styles.challengeTitle, { color: colors.text, fontFamily: fonts.headingSemi }]}>
              Book clubs
            </Text>
            <Text style={[styles.challengeSub, { color: colors.muted, fontFamily: fonts.body }]}>
              Read and discuss with other readers
            </Text>
          </View>
          <ChevronRightIcon size={18} color={colors.muted} />
        </Pressable>
      </ScrollView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1 },
  content: { paddingBottom: 40, paddingTop: 8 },
  topRow: {
    flexDirection: 'row',
    justifyContent: 'flex-end',
    paddingHorizontal: 18,
    paddingBottom: 6,
  },
  gear: {
    width: 40,
    height: 40,
    borderRadius: 12,
    alignItems: 'center',
    justifyContent: 'center',
    shadowColor: '#000',
    shadowOpacity: 0.08,
    shadowRadius: 12,
    shadowOffset: { width: 0, height: 4 },
    elevation: 4,
  },
  header: { alignItems: 'center', paddingHorizontal: 22, paddingBottom: 20, textAlign: 'center' },
  headerAvatar: { marginBottom: 14 },
  name: { fontSize: 22, marginBottom: 4 },
  handle: { fontSize: 13, marginBottom: 4 },
  bio: { fontSize: 13, maxWidth: 260, lineHeight: 19.5, textAlign: 'center' },
  follows: { flexDirection: 'row', gap: 28, marginTop: 16 },
  followItem: { alignItems: 'center' },
  followValue: { fontSize: 18 },
  followLabel: { fontSize: 11, marginTop: 2 },
  editBtn: {
    marginTop: 16,
    borderRadius: 999,
    borderWidth: 1,
    paddingHorizontal: 26,
    paddingVertical: 9,
  },
  editBtnText: { fontSize: 13 },
  levelWrap: { paddingHorizontal: 22, paddingBottom: 16 },
  levelCard: {
    borderRadius: 20,
    padding: 18,
    paddingHorizontal: 20,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    shadowColor: '#6F4E37',
    shadowOpacity: 0.3,
    shadowRadius: 28,
    shadowOffset: { width: 0, height: 12 },
    elevation: 8,
  },
  levelLeft: { flexDirection: 'row', alignItems: 'center', gap: 14 },
  levelCircle: {
    width: 52,
    height: 52,
    borderRadius: 26,
    backgroundColor: 'rgba(255,255,255,0.2)',
    alignItems: 'center',
    justifyContent: 'center',
  },
  levelCircleText: { fontFamily: 'Poppins_700Bold', color: '#FFFFFF', fontSize: 15 },
  levelTitle: { fontFamily: 'Poppins_600SemiBold', color: '#FFFFFF', fontSize: 15, marginBottom: 3 },
  levelSub: { fontFamily: 'Inter_400Regular', color: 'rgba(255,255,255,0.85)', fontSize: 12 },
  section: { paddingHorizontal: 22, paddingBottom: 16 },
  sectionHead: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between' },
  sectionTitle: { fontSize: 15, marginBottom: 12 },
  sectionTitleInline: { marginBottom: 0 },
  seeAll: { flexDirection: 'row', alignItems: 'center', gap: 2, paddingBottom: 12 },
  seeAllText: { fontSize: 13 },
  statsGrid: { flexDirection: 'row', flexWrap: 'wrap', justifyContent: 'space-between', rowGap: 12 },
  statCard: {
    width: '48.5%',
    borderRadius: 16,
    borderWidth: 1,
    padding: 16,
  },
  statValue: { fontSize: 22, marginBottom: 2 },
  statLabel: { fontSize: 12 },
  badgeRow: { flexDirection: 'row', gap: 14, marginTop: 12 },
  challengeCard: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 14,
    borderWidth: 1,
    borderRadius: 16,
    padding: 16,
    marginTop: 8,
  },
  challengeIcon: { width: 44, height: 44, borderRadius: 14, alignItems: 'center', justifyContent: 'center' },
  challengeText: { flex: 1 },
  challengeTitle: { fontSize: 15 },
  challengeSub: { fontSize: 12, marginTop: 3 },
  badgeItem: { flex: 1, alignItems: 'center' },
  badgeIcon: {
    width: '100%',
    aspectRatio: 1,
    borderRadius: 16,
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 6,
  },
  badgeName: { fontSize: 10, textAlign: 'center', lineHeight: 12 },
  emptyBadges: { fontSize: 14, paddingVertical: 20, width: '100%', textAlign: 'center' },
});

