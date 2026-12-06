import React, { useCallback, useState } from 'react';
import {
  ActivityIndicator,
  Image,
  Pressable,
  RefreshControl,
  ScrollView,
  StyleSheet,
  Text,
  View,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { LinearGradient } from 'expo-linear-gradient';
import { useFocusEffect, useNavigation, type NavigationProp } from '@react-navigation/native';
import { useTheme } from '../theme/ThemeContext';
import { useToast } from '../toast/ToastContext';
import { useAuth } from '../auth/AuthContext';
import { BellIcon, SearchIcon } from '../components/Icon';
import { Avatar } from '../components/Avatar';
import { fetchHome } from '../services/api';
import { coverGradients, type CoverVariant } from '../theme/tokens';
import { formatCount } from '../utils/format';
import type { HomeData, Story, StoryWithProgress } from '../services/api';
import type { MainTabParamList, RootStackParamList } from '../navigation/types';

type Nav = NavigationProp<RootStackParamList & MainTabParamList>;

/** Plain gradient / cover image (no text) — matches the design covers. */
function Cover({ story, width, height, rounded }: { story: Story; width: number; height: number; rounded: number }) {
  const hasImage = typeof story.cover === 'string' && !(story.cover in coverGradients);
  if (hasImage) {
    return <Image source={{ uri: story.cover }} style={{ width, height, borderRadius: rounded }} resizeMode="cover" />;
  }
  const colors = coverGradients[(story.cover ?? 'purple') as CoverVariant] ?? coverGradients.purple;
  return <LinearGradient colors={colors} style={{ width, height, borderRadius: rounded }} />;
}

/** Trending card: cover with ★ rating badge + title overlay, author below. */
function TrendingCard({
  story,
  onPress,
  onAuthorPress,
}: {
  story: Story;
  onPress: () => void;
  onAuthorPress: () => void;
}) {
  const { colors, fonts } = useTheme();
  const hasImage = typeof story.cover === 'string' && !(story.cover in coverGradients);
  return (
    <Pressable style={styles.trendWrap} onPress={onPress}>
      <View style={styles.trendCover}>
        {hasImage ? (
          <Image source={{ uri: story.cover }} style={StyleSheet.absoluteFill} resizeMode="cover" />
        ) : (
          <LinearGradient
            colors={coverGradients[(story.cover ?? 'purple') as CoverVariant] ?? coverGradients.purple}
            style={StyleSheet.absoluteFill}
          />
        )}
        <View style={styles.ratingPill}>
          <Text style={[styles.ratingText, { fontFamily: fonts.bodySemi }]}>★ {story.rating}</Text>
        </View>
        <Text style={[styles.trendTitle, { fontFamily: fonts.headingSemi }]} numberOfLines={3}>
          {story.title}
        </Text>
      </View>
      <Pressable onPress={onAuthorPress} hitSlop={6}>
        <Text style={[styles.trendAuthor, { color: colors.muted, fontFamily: fonts.body }]} numberOfLines={1}>
          {story.author}
        </Text>
      </Pressable>
    </Pressable>
  );
}

/** Editor's picks row card. */
function PickRow({
  story,
  onPress,
  onAuthorPress,
}: {
  story: Story;
  onPress: () => void;
  onAuthorPress: () => void;
}) {
  const { colors, fonts } = useTheme();
  return (
    <Pressable
      onPress={onPress}
      style={[styles.pickRow, { backgroundColor: colors.card, borderColor: colors.border }]}
    >
      <Cover story={story} width={60} height={86} rounded={10} />
      <View style={styles.pickInfo}>
        <Text style={[styles.pickGenre, { color: colors.purple, fontFamily: fonts.bodySemi }]}>
          {(story.genre || '').toUpperCase()}
        </Text>
        <Text style={[styles.pickTitle, { color: colors.text, fontFamily: fonts.headingSemi }]} numberOfLines={1}>
          {story.title}
        </Text>
        <Pressable onPress={onAuthorPress} hitSlop={6}>
          <Text style={[styles.pickAuthor, { color: colors.muted, fontFamily: fonts.body }]} numberOfLines={1}>
            {story.author}
          </Text>
        </Pressable>
        <View style={styles.pickMeta}>
          <Text style={[styles.pickMetaText, { color: colors.muted, fontFamily: fonts.bodyMedium }]}>
            ★ {story.rating}
          </Text>
          <Text style={[styles.pickMetaText, { color: colors.muted, fontFamily: fonts.bodyMedium }]}>
            {formatCount(story.views)}
          </Text>
          <Text style={[styles.pickMetaText, { color: colors.muted, fontFamily: fonts.bodyMedium }]}>
            {hoursLabel(story.reading_time)}
          </Text>
        </View>
      </View>
    </Pressable>
  );
}

/** Compact cover card used by the horizontal discovery rails. */
function MiniCard({
  story,
  onPress,
  onAuthorPress,
}: {
  story: Story;
  onPress: () => void;
  onAuthorPress: () => void;
}) {
  const { colors, fonts } = useTheme();
  return (
    <Pressable style={styles.miniWrap} onPress={onPress}>
      <Cover story={story} width={104} height={148} rounded={12} />
      <Text style={[styles.miniTitle, { color: colors.text, fontFamily: fonts.bodySemi }]} numberOfLines={2}>
        {story.title}
      </Text>
      <Pressable onPress={onAuthorPress} hitSlop={6}>
        <Text style={[styles.miniAuthor, { color: colors.muted, fontFamily: fonts.body }]} numberOfLines={1}>
          {story.author}
        </Text>
      </Pressable>
    </Pressable>
  );
}

/** Horizontal rail of MiniCards with a heading and optional See all. */
function Rail({
  title,
  stories,
  onOpen,
  onOpenWriter,
  onSeeAll,
}: {
  title: string;
  stories: Story[];
  onOpen: (s: Story) => void;
  onOpenWriter: (s: Story) => void;
  onSeeAll: () => void;
}) {
  const { colors, fonts } = useTheme();
  if (stories.length === 0) {
    return null;
  }
  return (
    <View style={styles.railWrap}>
      <View style={styles.sectionHead}>
        <Text style={[styles.h3, { color: colors.text, fontFamily: fonts.headingSemi }]}>{title}</Text>
        <Pressable onPress={onSeeAll} hitSlop={6}>
          <Text style={[styles.seeAll, { color: colors.purple, fontFamily: fonts.bodyMedium }]}>See all</Text>
        </Pressable>
      </View>
      <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.miniRail}>
        {stories.map((s) => (
          <MiniCard key={s.uuid} story={s} onPress={() => onOpen(s)} onAuthorPress={() => onOpenWriter(s)} />
        ))}
      </ScrollView>
    </View>
  );
}

/** Continue reading card — single big card with chapter + progress. */
function ContinueCard({
  story,
  onPress,
  onAuthorPress,
}: {
  story: StoryWithProgress;
  onPress: () => void;
  onAuthorPress: () => void;
}) {
  const { colors, fonts } = useTheme();
  const pct = Math.round(story.progress);
  return (
    <Pressable
      onPress={onPress}
      style={[styles.contCard, { backgroundColor: colors.card, borderColor: colors.border }]}
    >
      <Cover story={story} width={78} height={110} rounded={12} />
      <View style={styles.contInfo}>
        <Text style={[styles.contGenre, { color: colors.purple, fontFamily: fonts.bodySemi }]}>
          {(story.genre || '').toUpperCase()}
        </Text>
        <Text style={[styles.contTitle, { color: colors.text, fontFamily: fonts.headingSemi }]} numberOfLines={2}>
          {story.title}
        </Text>
        <Pressable onPress={onAuthorPress} hitSlop={6}>
          <Text style={[styles.contAuthor, { color: colors.muted, fontFamily: fonts.body }]} numberOfLines={1}>
            {story.author}
          </Text>
        </Pressable>
        <View style={styles.contBottom}>
          <View style={styles.contMetaRow}>
            <Text style={[styles.contMeta, { color: colors.muted, fontFamily: fonts.bodyMedium }]}>
              Chapter {story.chapter_number || 1}
            </Text>
            <Text style={[styles.contMeta, { color: colors.muted, fontFamily: fonts.bodyMedium }]}>{pct}%</Text>
          </View>
          <View style={[styles.contBar, { backgroundColor: colors.chip }]}>
            <LinearGradient colors={[colors.purple, colors.lav]} style={[styles.contFill, { width: `${pct}%` }]} />
          </View>
        </View>
      </View>
    </Pressable>
  );
}

/** Convert a reading-time string into the "5h" style shown in the design. */
function hoursLabel(readingTime: string): string {
  const h = readingTime.match(/(\d+(?:\.\d+)?)\s*h/i);
  if (h) {
    return `${Math.round(parseFloat(h[1]))}h`;
  }
  const m = readingTime.match(/(\d+)\s*min/i);
  if (m) {
    return `${Math.max(1, Math.round(parseInt(m[1], 10) / 60))}h`;
  }
  return '';
}

export function HomeScreen() {
  const { colors, fonts } = useTheme();
  const { showToast } = useToast();
  const { account } = useAuth();
  const navigation = useNavigation<Nav>();

  const [feed, setFeed] = useState<HomeData | null>(null);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [error, setError] = useState<string | null>(null);

  const load = useCallback(async (mode: 'initial' | 'refresh' = 'initial') => {
    if (mode === 'refresh') {
      setRefreshing(true);
    } else {
      setLoading(true);
    }
    try {
      const res = await fetchHome();
      setFeed(res.data);
      setError(null);
    } catch (e) {
      setError(e instanceof Error ? e.message : 'Could not load feed');
      if (mode === 'refresh') {
        showToast('Could not refresh the feed', 'error');
      }
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, [showToast]);

  useFocusEffect(
    useCallback(() => {
      load('initial');
    }, [load]),
  );

  const hour = new Date().getHours();

  const openStory = (story: Story) => navigation.navigate('StoryDetail', { story });
  const openWriter = (story: Story) =>
    navigation.navigate('WriterProfile', { writerUuid: story.writer_uuid, penName: story.author });
  const goDiscover = () => navigation.navigate('Discover');

  if (loading && !feed) {
    return (
      <SafeAreaView style={[styles.center, { backgroundColor: colors.bg }]}>
        <ActivityIndicator size="large" color={colors.purple} />
      </SafeAreaView>
    );
  }

  if (!feed) {
    return (
      <SafeAreaView style={[styles.center, { backgroundColor: colors.bg }]}>
        <Text style={[styles.errorText, { color: colors.muted, fontFamily: fonts.body }]}>
          {error ?? 'Could not load your feed.'}
        </Text>
        <Pressable style={[styles.retry, { backgroundColor: colors.purple }]} onPress={() => load('initial')}>
          <Text style={[styles.retryText, { color: colors.onPrimary, fontFamily: fonts.bodySemi }]}>Retry</Text>
        </Pressable>
      </SafeAreaView>
    );
  }

  const continueStory = feed.continue_reading[0];
  const greeting = `${feed.greeting.time_of_day},`;
  const name =
    feed.greeting.name ||
    (account && 'username' in account && account.username ? account.username : 'Reader');

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: colors.bg }]} edges={['top']}>
      <ScrollView
        showsVerticalScrollIndicator={false}
        contentContainerStyle={styles.content}
        refreshControl={
          <RefreshControl refreshing={refreshing} onRefresh={() => load('refresh')} tintColor={colors.purple} />
        }
      >
        {/* Header: greeting + bell + avatar */}
        <View style={styles.header}>
          <View>
            <Text style={[styles.greet, { color: colors.muted, fontFamily: fonts.body }]}>{greeting}</Text>
            <Text style={[styles.name, { color: colors.text, fontFamily: fonts.heading }]}>{name} ✨</Text>
          </View>
          <View style={styles.headerRight}>
            <Pressable
              style={[styles.bell, { backgroundColor: colors.chip }]}
              onPress={() => navigation.navigate('Notifications')}
            >
              <BellIcon size={20} color={colors.text} />
              <View style={[styles.bellDot, { borderColor: colors.card }]} />
            </Pressable>
            <Avatar
              name={name}
              avatar={account && 'avatar' in account ? account.avatar : null}
              size={42}
              shadow={false}
            />
          </View>
        </View>

        {/* Search */}
        <View style={styles.searchWrap}>
          <Pressable style={[styles.search, { backgroundColor: colors.chip }]} onPress={goDiscover}>
            <SearchIcon size={18} color={colors.muted} />
            <Text style={[styles.searchText, { color: colors.muted, fontFamily: fonts.body }]}>
              Search millions of stories…
            </Text>
          </Pressable>
        </View>

        {/* Continue reading */}
        {continueStory && (
          <View style={styles.continueWrap}>
            <Text style={[styles.h3, { color: colors.text, fontFamily: fonts.headingSemi }]}>Continue reading</Text>
            <ContinueCard story={continueStory} onPress={() => openStory(continueStory)} onAuthorPress={() => openWriter(continueStory)} />
          </View>
        )}

        {/* Trending now */}
        <View style={styles.trendWrap}>
          <View style={styles.sectionHead}>
            <Text style={[styles.h3, { color: colors.text, fontFamily: fonts.headingSemi }]}>Trending now</Text>
            <Pressable onPress={goDiscover} hitSlop={6}>
              <Text style={[styles.seeAll, { color: colors.purple, fontFamily: fonts.bodyMedium }]}>See all</Text>
            </Pressable>
          </View>
          <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.rail}>
            {feed.trending.map((s) => (
              <TrendingCard key={s.uuid} story={s} onPress={() => openStory(s)} onAuthorPress={() => openWriter(s)} />
            ))}
          </ScrollView>
        </View>

        <Rail
          title="Popular this week"
          stories={feed.popular_this_week}
          onOpen={openStory}
          onOpenWriter={openWriter}
          onSeeAll={goDiscover}
        />

        {feed.recommended.length > 0 && (
          <Rail
            title="Recommended for you"
            stories={feed.recommended}
            onOpen={openStory}
            onOpenWriter={openWriter}
            onSeeAll={goDiscover}
          />
        )}

        <Rail
          title="Recently updated"
          stories={feed.recently_updated}
          onOpen={openStory}
          onOpenWriter={openWriter}
          onSeeAll={goDiscover}
        />

        <Rail
          title="New releases"
          stories={feed.new_releases}
          onOpen={openStory}
          onOpenWriter={openWriter}
          onSeeAll={goDiscover}
        />

        {/* Browse genres */}
        <View style={styles.genresWrap}>
          <Text style={[styles.h3, styles.h3Block, { color: colors.text, fontFamily: fonts.headingSemi }]}>
            Popular genres
          </Text>
          <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.genreRail}>
            {feed.genres.map((g) => (
              <Pressable
                key={g.uuid}
                style={[styles.genreChip, { backgroundColor: colors.chip, borderColor: colors.border }]}
                onPress={goDiscover}
              >
                <Text style={[styles.genreText, { color: colors.text, fontFamily: fonts.bodyMedium }]}>{g.name}</Text>
              </Pressable>
            ))}
          </ScrollView>
        </View>

        {/* Editor's picks */}
        {feed.picks.length > 0 && (
          <View style={styles.picksWrap}>
            <Text style={[styles.h3, styles.h3Block, { color: colors.text, fontFamily: fonts.headingSemi }]}>
              Editor's picks
            </Text>
            <View style={styles.picksList}>
              {feed.picks.map((s) => (
                <PickRow key={s.uuid} story={s} onPress={() => openStory(s)} onAuthorPress={() => openWriter(s)} />
              ))}
            </View>
          </View>
        )}

        <Rail
          title="Completed stories"
          stories={feed.completed}
          onOpen={openStory}
          onOpenWriter={openWriter}
          onSeeAll={goDiscover}
        />

        <Rail
          title="Recently added"
          stories={feed.recently_added}
          onOpen={openStory}
          onOpenWriter={openWriter}
          onSeeAll={goDiscover}
        />

        {/* Featured authors */}
        {feed.featured_writers.length > 0 && (
          <View style={styles.writersWrap}>
            <Text style={[styles.h3, styles.h3Block, { color: colors.text, fontFamily: fonts.headingSemi }]}>
              Featured authors
            </Text>
            <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.writerRail}>
              {feed.featured_writers.map((w) => (
                <Pressable
                  key={w.uuid}
                  style={styles.writerCard}
                  onPress={() => navigation.navigate('WriterProfile', { writerUuid: w.uuid, penName: w.pen_name })}
                >
                  <Avatar name={w.pen_name} avatar={w.avatar} size={56} />
                  <Text
                    style={[styles.writerName, { color: colors.text, fontFamily: fonts.bodySemi }]}
                    numberOfLines={1}
                  >
                    {w.pen_name}
                  </Text>
                  <Text style={[styles.writerMeta, { color: colors.muted, fontFamily: fonts.body }]}>
                    {w.story_count} {w.story_count === 1 ? 'story' : 'stories'}
                  </Text>
                </Pressable>
              ))}
            </ScrollView>
          </View>
        )}
      </ScrollView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1 },
  center: { flex: 1, alignItems: 'center', justifyContent: 'center', gap: 14, padding: 24 },
  content: { paddingTop: 8, paddingBottom: 110 },
  errorText: { fontSize: 14, textAlign: 'center' },
  retry: { paddingHorizontal: 22, paddingVertical: 10, borderRadius: 12 },
  retryText: { fontSize: 14 },

  // Header
  header: {    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: 22,
    paddingTop: 12,
    paddingBottom: 16,
  },
  greet: { fontSize: 13, marginBottom: 2 },
  name: { fontSize: 22 },
  headerRight: { flexDirection: 'row', gap: 10, alignItems: 'center' },
  bell: {
    width: 42,
    height: 42,
    borderRadius: 12,
    alignItems: 'center',
    justifyContent: 'center',
    position: 'relative',
  },
  bellDot: {
    position: 'absolute',
    top: 9,
    right: 10,
    width: 8,
    height: 8,
    borderRadius: 4,
    backgroundColor: '#FF6B6B',
    borderWidth: 2,
  },
  avatar: { width: 42, height: 42, borderRadius: 21 },

  // Search
  searchWrap: { paddingHorizontal: 22, paddingBottom: 18 },
  search: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
    height: 48,
    borderRadius: 14,
    paddingHorizontal: 16,
  },
  searchText: { fontSize: 14 },

  // Continue reading
  continueWrap: { paddingHorizontal: 22, paddingBottom: 10 },
  contCard: {
    flexDirection: 'row',
    gap: 16,
    borderRadius: 20,
    borderWidth: 1,
    padding: 16,
    shadowColor: '#000',
    shadowOpacity: 0.06,
    shadowRadius: 18,
    shadowOffset: { width: 0, height: 6 },
    elevation: 3,
  },
  contInfo: { flex: 1, flexDirection: 'column' },
  contGenre: { fontSize: 11, letterSpacing: 0.5, marginBottom: 3 },
  contTitle: { fontSize: 17, lineHeight: 20, marginBottom: 2 },
  contAuthor: { fontSize: 13 },
  contBottom: { marginTop: 'auto', paddingTop: 10 },
  contMetaRow: { flexDirection: 'row', justifyContent: 'space-between', marginBottom: 6 },
  contMeta: { fontSize: 11 },
  contBar: { height: 6, borderRadius: 3, overflow: 'hidden' },
  contFill: { height: '100%', borderRadius: 3 },

  // Trending
  trendWrap: { paddingTop: 18, paddingBottom: 6 },
  sectionHead: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: 22,
    paddingBottom: 12,
  },
  h3: { fontSize: 16 },
  seeAll: { fontSize: 13 },
  rail: { paddingHorizontal: 22, gap: 14, paddingBottom: 6 },
  trendCover: {
    width: 120,
    height: 168,
    borderRadius: 16,
    overflow: 'hidden',
    padding: 12,
    justifyContent: 'flex-end',
    shadowColor: '#000',
    shadowOpacity: 0.12,
    shadowRadius: 20,
    shadowOffset: { width: 0, height: 8 },
    elevation: 4,
  },
  ratingPill: {
    position: 'absolute',
    top: 10,
    right: 10,
    backgroundColor: 'rgba(0,0,0,0.35)',
    paddingHorizontal: 7,
    paddingVertical: 3,
    borderRadius: 999,
  },
  ratingText: { color: '#FFFFFF', fontSize: 10 },
  trendTitle: {
    position: 'absolute',
    left: 12,
    right: 12,
    bottom: 12,
    color: '#FFFFFF',
    fontSize: 14,
    lineHeight: 16,
    textShadowColor: 'rgba(0,0,0,0.4)',
    textShadowOffset: { width: 0, height: 1 },
    textShadowRadius: 6,
  },
  trendAuthor: { fontSize: 12, marginTop: 8, marginHorizontal: 2 },

  // Genres
  genresWrap: { paddingTop: 16, paddingBottom: 6 },
  h3Block: { paddingHorizontal: 22, marginBottom: 12 },
  genreRail: { paddingHorizontal: 22, gap: 10, paddingBottom: 4 },
  genreChip: { paddingHorizontal: 16, paddingVertical: 9, borderRadius: 999, borderWidth: 1 },
  genreText: { fontSize: 13 },

  // Picks
  picksWrap: { paddingTop: 18, paddingBottom: 6 },
  picksList: { paddingHorizontal: 22, gap: 12 },
  railWrap: { paddingTop: 18 },
  miniRail: { paddingHorizontal: 22, gap: 14, paddingBottom: 4 },
  miniWrap: { width: 104 },
  miniTitle: { fontSize: 13, marginTop: 8, lineHeight: 18 },
  miniAuthor: { fontSize: 11, marginTop: 2 },
  writersWrap: { paddingTop: 20, paddingBottom: 6 },
  writerRail: { paddingHorizontal: 22, gap: 20 },
  writerCard: { alignItems: 'center', width: 84 },
  writerName: { fontSize: 12.5, marginTop: 8, textAlign: 'center' },
  writerMeta: { fontSize: 10.5, marginTop: 2 },
  pickRow: {
    flexDirection: 'row',
    gap: 14,
    padding: 12,
    borderRadius: 18,
    borderWidth: 1,
  },
  pickInfo: { flex: 1 },
  pickGenre: { fontSize: 10, letterSpacing: 0.5, marginBottom: 3 },
  pickTitle: { fontSize: 15, marginBottom: 2 },
  pickAuthor: { fontSize: 12, marginBottom: 8 },
  pickMeta: { flexDirection: 'row', gap: 12 },
  pickMetaText: { fontSize: 11 },
});

