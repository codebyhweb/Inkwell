import React, { useCallback, useEffect, useState } from 'react';
import {
  ActivityIndicator,
  Image,
  Pressable,
  ScrollView,
  StyleSheet,
  Text,
  View,
  useWindowDimensions,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import type { NativeStackScreenProps } from '@react-navigation/native-stack';
import { useTheme } from '../theme/ThemeContext';
import { useToast } from '../toast/ToastContext';
import { StoryCard } from '../components/StoryCard';
import { CheckIcon, ChevronLeftIcon, EyeIcon, StarIcon } from '../components/Icon';
import { fetchWriterProfile } from '../services/api';
import { formatCount } from '../utils/format';
import type { WriterProfile } from '../services/api';
import type { RootStackParamList } from '../navigation/types';

type Props = NativeStackScreenProps<RootStackParamList, 'WriterProfile'>;

export function WriterProfileScreen({ route, navigation }: Props) {
  const { writerUuid, penName } = route.params;
  const { colors, fonts } = useTheme();
  const { showToast } = useToast();
  const { width: screenWidth } = useWindowDimensions();
  const cardWidth = (screenWidth - 22 * 2 - 12) / 2;

  const [profile, setProfile] = useState<WriterProfile | null>(null);
  const [loading, setLoading] = useState(true);

  const load = useCallback(async () => {
    setLoading(true);
    try {
      const res = await fetchWriterProfile(writerUuid);
      setProfile(res.data);
    } catch {
      showToast('Could not load this author', 'error');
    } finally {
      setLoading(false);
    }
  }, [writerUuid, showToast]);

  useEffect(() => {
    load();
  }, [load]);

  if (loading && !profile) {
    return (
      <SafeAreaView style={[styles.center, { backgroundColor: colors.bg }]}>
        <ActivityIndicator size="large" color={colors.purple} />
      </SafeAreaView>
    );
  }

  if (!profile) {
    return (
      <SafeAreaView style={[styles.center, { backgroundColor: colors.bg }]}>
        <Text style={[styles.errorText, { color: colors.muted, fontFamily: fonts.body }]}>
          Could not find this author.
        </Text>
        <Pressable style={[styles.retry, { backgroundColor: colors.purple }]} onPress={load}>
          <Text style={[styles.retryText, { color: colors.onPrimary, fontFamily: fonts.bodySemi }]}>Retry</Text>
        </Pressable>
      </SafeAreaView>
    );
  }

  const { writer, stats, stories } = profile;
  const initial = (writer.pen_name || 'A').charAt(0).toUpperCase();

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: colors.bg }]} edges={['top', 'bottom']}>
      <View style={styles.topBar}>
        <Pressable style={styles.iconBtn} onPress={() => navigation.goBack()}>
          <ChevronLeftIcon size={24} color={colors.text} />
        </Pressable>
        <Text style={[styles.topTitle, { color: colors.text, fontFamily: fonts.bodySemi }]}>
          {writer.pen_name || penName || 'Author'}
        </Text>
        <View style={styles.iconBtn} />
      </View>

      <ScrollView showsVerticalScrollIndicator={false} contentContainerStyle={styles.content}>
        <View style={styles.hero}>
          {writer.avatar ? (
            <Image source={{ uri: writer.avatar }} style={styles.avatar} />
          ) : (
            <View style={[styles.avatarFallback, { backgroundColor: colors.purple }]}>
              <Text style={[styles.avatarInitial, { color: colors.onPrimary, fontFamily: fonts.heading }]}>
                {initial}
              </Text>
            </View>
          )}

          <View style={styles.nameRow}>
            <Text style={[styles.name, { color: colors.text, fontFamily: fonts.heading }]}>
              {writer.pen_name}
            </Text>
            {writer.verified && <CheckIcon size={18} color={colors.purple} />}
          </View>

          {!!writer.display_name && writer.display_name !== writer.pen_name && (
            <Text style={[styles.display, { color: colors.muted, fontFamily: fonts.body }]}>
              {writer.display_name}
            </Text>
          )}

          {!!writer.genre_focus && (
            <Text style={[styles.genreFocus, { color: colors.purple, fontFamily: fonts.bodySemi }]}>
              {writer.genre_focus}
            </Text>
          )}

          {!!writer.bio && (
            <Text style={[styles.bio, { color: colors.muted, fontFamily: fonts.body, lineHeight: 23 }]}>
              {writer.bio}
            </Text>
          )}
        </View>

        <View style={[styles.statsCard, { backgroundColor: colors.card, borderColor: colors.border }]}>
          <Stat label="Stories" value={String(stats.story_count)} />
          <Stat label="Followers" value={formatCount(writer.followers_count)} />
          <Stat label="Views" value={formatCount(stats.total_views)} />
          <Stat label="Rating" value={String(stats.avg_rating)} icon="star" />
        </View>

        {stories.length > 0 && (
          <>
            <Text style={[styles.sectionTitle, { color: colors.text, fontFamily: fonts.headingSemi }]}>
              Stories by {writer.pen_name}
            </Text>
            <View style={styles.grid}>
              {stories.map((story) => (
                <StoryCard
                  key={story.uuid}
                  story={story}
                  width={cardWidth}
                  style={styles.gridCard}
                  onPress={(s) => navigation.navigate('StoryDetail', { story: s })}
                  onAuthorPress={(s) =>
                    navigation.replace('WriterProfile', { writerUuid: s.writer_uuid, penName: s.author })
                  }
                />
              ))}
            </View>
          </>
        )}
      </ScrollView>
    </SafeAreaView>
  );
}

function Stat({ label, value, icon }: { label: string; value: string; icon?: 'star' }) {
  const { colors, fonts } = useTheme();
  return (
    <View style={styles.stat}>
      <View style={styles.statValueRow}>
        {icon === 'star' && <StarIcon size={13} color={colors.gold} />}
        <Text style={[styles.statValue, { color: colors.text, fontFamily: fonts.headingSemi }]}>{value}</Text>
      </View>
      <Text style={[styles.statLabel, { color: colors.muted, fontFamily: fonts.body }]}>{label}</Text>
    </View>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1 },
  center: { flex: 1, alignItems: 'center', justifyContent: 'center', gap: 14, padding: 24 },
  topBar: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: 12,
    paddingVertical: 8,
  },
  iconBtn: { width: 40, height: 40, alignItems: 'center', justifyContent: 'center' },
  topTitle: { fontSize: 15 },
  content: { paddingBottom: 40 },
  hero: { alignItems: 'center', paddingHorizontal: 24, marginTop: 10 },
  avatar: { width: 92, height: 92, borderRadius: 46, marginBottom: 14 },
  avatarFallback: {
    width: 92,
    height: 92,
    borderRadius: 46,
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 14,
    shadowColor: '#000',
    shadowOpacity: 0.3,
    shadowRadius: 12,
    shadowOffset: { width: 0, height: 6 },
    elevation: 6,
  },
  avatarInitial: { fontSize: 40 },
  nameRow: { flexDirection: 'row', alignItems: 'center', gap: 8 },
  name: { fontSize: 24 },
  display: { fontSize: 13, marginTop: 4 },
  genreFocus: { fontSize: 13, marginTop: 8 },
  bio: { fontSize: 14, marginTop: 12, textAlign: 'center' },
  statsCard: {
    flexDirection: 'row',
    marginHorizontal: 22,
    marginTop: 24,
    borderRadius: 18,
    borderWidth: 1,
    paddingVertical: 16,
  },
  stat: { flex: 1, alignItems: 'center', gap: 4 },
  statValueRow: { flexDirection: 'row', alignItems: 'center', gap: 4 },
  statValue: { fontSize: 17 },
  statLabel: { fontSize: 11 },
  sectionTitle: { fontSize: 19, marginHorizontal: 22, marginTop: 30, marginBottom: 14 },
  grid: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    justifyContent: 'space-between',
    paddingHorizontal: 22,
    rowGap: 24,
  },
  gridCard: { marginRight: 0 },
  errorText: { fontSize: 14, textAlign: 'center' },
  retry: { paddingHorizontal: 22, paddingVertical: 10, borderRadius: 12 },
  retryText: { fontSize: 14 },
});
