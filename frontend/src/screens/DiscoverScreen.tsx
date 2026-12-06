import React, { useCallback, useEffect, useRef, useState } from 'react';
import {
  ActivityIndicator,
  Pressable,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  View,
  useWindowDimensions,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { LinearGradient } from 'expo-linear-gradient';
import { useFocusEffect, useNavigation } from '@react-navigation/native';
import type { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { useTheme } from '../theme/ThemeContext';
import { useToast } from '../toast/ToastContext';
import { SectionHeader } from '../components/SectionHeader';
import { StoryCard } from '../components/StoryCard';
import { ChevronLeftIcon, SearchIcon } from '../components/Icon';
import { fetchCategories, fetchLanguages, fetchStories, fetchTags } from '../services/api';
import type { LanguageOption, StoryFilters, Tag } from '../services/api';
import type { Category, Story } from '../services/api';
import { coverGradients, type CoverVariant } from '../theme/tokens';
import { formatCount } from '../utils/format';
import type { RootStackParamList } from '../navigation/types';

const GRADIENT_KEYS = Object.keys(coverGradients) as CoverVariant[];

function variantFor(index: number): CoverVariant {
  return GRADIENT_KEYS[index % GRADIENT_KEYS.length];
}

export function DiscoverScreen() {
  const { colors, fonts } = useTheme();
  const { showToast } = useToast();
  const { width: screenWidth } = useWindowDimensions();
  const navigation = useNavigation<NativeStackNavigationProp<RootStackParamList>>();

  const cardWidth = (screenWidth - 22 * 2 - 12) / 2;

  const [query, setQuery] = useState('');
  const [categories, setCategories] = useState<Category[]>([]);
  const [languages, setLanguages] = useState<LanguageOption[]>([]);
  const [tags, setTags] = useState<Tag[]>([]);
  const [selectedSlug, setSelectedSlug] = useState<string | null>(null);
  const [selectedTag, setSelectedTag] = useState<string>('');
  const [language, setLanguage] = useState<string>('');
  const [completion, setCompletion] = useState<'' | 'ongoing' | 'completed'>('');
  const [premium, setPremium] = useState<'' | '0' | '1'>('');
  const [sort, setSort] = useState<NonNullable<StoryFilters['sort']>>('trending');
  const [results, setResults] = useState<Story[] | null>(null);
  const [searching, setSearching] = useState(false);
  const [loading, setLoading] = useState(true);
  const debounceRef = useRef<ReturnType<typeof setTimeout> | null>(null);

  const loadReference = useCallback(async () => {
    try {
      const [c, l, t] = await Promise.all([fetchCategories(), fetchLanguages(), fetchTags()]);
      setCategories(c.data.categories);
      setLanguages(l.data.languages);
      setTags(t.data.tags.filter((tag) => tag.usage_count > 0));
    } catch {
      showToast('Could not load Discover', 'error');
    } finally {
      setLoading(false);
    }
  }, [showToast]);

  const runSearch = useCallback(
    async (
      q: string,
      slug: string | null,
      lang: string,
      comp: '' | 'ongoing' | 'completed',
      prem: '' | '0' | '1',
      order: NonNullable<StoryFilters['sort']>,
      tagSlug: string,
    ) => {
      const hasFilters =
        q.trim() !== '' || slug !== null || lang !== '' || comp !== '' || prem !== '' || order !== 'trending' || tagSlug !== '';
      if (!hasFilters) {
        setResults(null);
        return;
      }

      setSearching(true);
      try {
        const params: StoryFilters = { sort: order, limit: 30 };
        if (q.trim()) {
          params.q = q.trim();
        }
        if (slug) {
          params.genre = [slug];
        }
        if (lang) {
          params.language = lang;
        }
        if (comp) {
          params.completion = comp;
        }
        if (prem !== '') {
          params.premium = prem === '1' ? 1 : 0;
        }
        if (tagSlug) {
          params.tag = tagSlug;
        }
        const res = await fetchStories(params);
        setResults(res.data.items);
      } catch {
        setResults([]);
      } finally {
        setSearching(false);
      }
    },
    [],
  );

  useEffect(() => {
    if (debounceRef.current) {
      clearTimeout(debounceRef.current);
    }
    const idle =
      !query.trim() && !selectedSlug && !language && !completion && premium === '' && sort === 'trending' && !selectedTag;
    if (idle) {
      setResults(null);
      return;
    }
    debounceRef.current = setTimeout(
      () => runSearch(query, selectedSlug, language, completion, premium, sort, selectedTag),
      300,
    );
    return () => {
      if (debounceRef.current) {
        clearTimeout(debounceRef.current);
      }
    };
  }, [query, selectedSlug, language, completion, premium, sort, selectedTag, runSearch]);

  useFocusEffect(
    useCallback(() => {
      loadReference();
    }, [loadReference]),
  );

  const showResults = results !== null;
  const openStory = (story: Story) => navigation.navigate('StoryDetail', { story });
  const openWriter = (story: Story) =>
    navigation.navigate('WriterProfile', { writerUuid: story.writer_uuid, penName: story.author });

  const selectCategory = (slug: string) => {
    setSelectedSlug(slug);
    setQuery('');
  };
  const clearFilter = () => {
    setSelectedSlug(null);
    setSelectedTag('');
    setQuery('');
    setLanguage('');
    setCompletion('');
    setPremium('');
    setSort('trending');
    setResults(null);
  };

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: colors.bg }]} edges={['top']}>
      <ScrollView showsVerticalScrollIndicator={false} contentContainerStyle={styles.content}>
        <Text style={[styles.heading, { color: colors.text, fontFamily: fonts.heading }]}>Discover</Text>
        <Text style={[styles.sub, { color: colors.muted, fontFamily: fonts.body }]}>
          Find your next favorite story
        </Text>

        <View style={[styles.search, { backgroundColor: colors.chip }]}>
          <SearchIcon size={18} color={colors.muted} />
          <TextInput
            style={[styles.searchInput, { color: colors.text, fontFamily: fonts.body }]}
            placeholder="Search millions of stories…"
            placeholderTextColor={colors.muted}
            value={query}
            onChangeText={setQuery}
          />
        </View>

        {showResults || searching ? (
          <>
            <View style={styles.filterRow}>
              {selectedSlug ? (
                <Pressable style={styles.back} onPress={clearFilter}>
                  <ChevronLeftIcon size={16} color={colors.purple} />
                  <Text style={[styles.backText, { color: colors.purple, fontFamily: fonts.bodySemi }]}>
                    Clear filters
                  </Text>
                </Pressable>
              ) : null}
            </View>

            <ScrollView
              horizontal
              showsHorizontalScrollIndicator={false}
              contentContainerStyle={styles.chipRail}
            >
              {(['trending', 'latest', 'updated', 'reads', 'rating'] as const).map((s) => (
                <Pressable
                  key={s}
                  style={[
                    styles.chip,
                    {
                      backgroundColor: sort === s ? colors.purple : colors.chip,
                      borderColor: sort === s ? colors.purple : colors.border,
                    },
                  ]}
                  onPress={() => setSort(s)}
                >
                  <Text
                    style={[
                      styles.chipText,
                      { color: sort === s ? colors.onPrimary : colors.text, fontFamily: fonts.bodyMedium },
                    ]}
                  >
                    {{ trending: 'Trending', latest: 'Newest', updated: 'Recently updated', reads: 'Most read', rating: 'Highest rated' }[s]}
                  </Text>
                </Pressable>
              ))}
            </ScrollView>

            <ScrollView
              horizontal
              showsHorizontalScrollIndicator={false}
              contentContainerStyle={styles.chipRail}
            >
              <Pressable
                style={[
                  styles.chip,
                  {
                    backgroundColor: completion === '' ? colors.chip : colors.purple,
                    borderColor: completion === '' ? colors.border : colors.purple,
                  },
                ]}
                onPress={() => setCompletion('')}
              >
                <Text
                  style={[
                    styles.chipText,
                    { color: completion === '' ? colors.text : colors.onPrimary, fontFamily: fonts.bodyMedium },
                  ]}
                >
                  Any status
                </Text>
              </Pressable>
              {([
                ['ongoing', 'Ongoing'],
                ['completed', 'Completed'],
              ] as const).map(([value, label]) => (
                <Pressable
                  key={value}
                  style={[
                    styles.chip,
                    {
                      backgroundColor: completion === value ? colors.purple : colors.chip,
                      borderColor: completion === value ? colors.purple : colors.border,
                    },
                  ]}
                  onPress={() => setCompletion(value)}
                >
                  <Text
                    style={[
                      styles.chipText,
                      { color: completion === value ? colors.onPrimary : colors.text, fontFamily: fonts.bodyMedium },
                    ]}
                  >
                    {label}
                  </Text>
                </Pressable>
              ))}
              {([
                ['0', 'Free'],
                ['1', 'Premium'],
              ] as const).map(([value, label]) => (
                <Pressable
                  key={value}
                  style={[
                    styles.chip,
                    {
                      backgroundColor: premium === value ? colors.purple : colors.chip,
                      borderColor: premium === value ? colors.purple : colors.border,
                    },
                  ]}
                  onPress={() => setPremium(premium === value ? '' : value)}
                >
                  <Text
                    style={[
                      styles.chipText,
                      { color: premium === value ? colors.onPrimary : colors.text, fontFamily: fonts.bodyMedium },
                    ]}
                  >
                    {label}
                  </Text>
                </Pressable>
              ))}
              {languages.filter((l) => l.story_count > 0).map((l) => (
                <Pressable
                  key={l.code}
                  style={[
                    styles.chip,
                    {
                      backgroundColor: language === l.code ? colors.purple : colors.chip,
                      borderColor: language === l.code ? colors.purple : colors.border,
                    },
                  ]}
                  onPress={() => setLanguage(language === l.code ? '' : l.code)}
                >
                  <Text
                    style={[
                      styles.chipText,
                      { color: language === l.code ? colors.onPrimary : colors.text, fontFamily: fonts.bodyMedium },
                    ]}
                  >
                    {l.name}
                  </Text>
                </Pressable>
              ))}
            </ScrollView>

            {tags.length > 0 && (
              <View style={styles.tagWrap}>
                <Text style={[styles.tagLabel, { color: colors.muted, fontFamily: fonts.bodySemi }]}>TAGS</Text>
                <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.chipRail}>
                  {tags.map((t) => (
                    <Pressable
                      key={t.slug}
                      style={[
                        styles.tagChip,
                        {
                          backgroundColor: selectedTag === t.slug ? colors.purple : 'transparent',
                          borderColor: selectedTag === t.slug ? colors.purple : colors.border,
                        },
                      ]}
                      onPress={() => setSelectedTag(selectedTag === t.slug ? '' : t.slug)}
                    >
                      <Text
                        style={[
                          styles.tagChipText,
                          {
                            color: selectedTag === t.slug ? colors.onPrimary : colors.muted,
                            fontFamily: fonts.bodyMedium,
                          },
                        ]}
                      >
                        {t.name}
                      </Text>
                    </Pressable>
                  ))}
                </ScrollView>
              </View>
            )}

            <SectionHeader title="Results" />
            {!searching && results && results.length > 0 && (
              <Text style={[styles.resultsCount, { color: colors.muted, fontFamily: fonts.body }]}>
                {results.length} {results.length === 1 ? 'story' : 'stories'} found
              </Text>
            )}
            {searching ? (
              <View style={styles.loadingRow}>
                <ActivityIndicator color={colors.purple} />
              </View>
            ) : results && results.length > 0 ? (
              <View style={styles.resultsGrid}>
                {results.map((story) => (
                  <StoryCard
                    key={story.uuid}
                    story={story}
                    width={cardWidth}
                    style={styles.gridCard}
                    onPress={openStory}
                    onAuthorPress={openWriter}
                  />
                ))}
              </View>
            ) : (
              <Text style={[styles.empty, { color: colors.muted, fontFamily: fonts.body }]}>
                No stories found. Try a different search.
              </Text>
            )}
          </>
        ) : loading ? (
          <View style={styles.loadingRow}>
            <ActivityIndicator color={colors.purple} />
          </View>
        ) : (
          <>
            <SectionHeader title="Top Categories" />
            <View style={styles.grid}>
              {categories.map((c, i) => (
                <CategoryCard
                  key={c.uuid}
                  name={c.name}
                  count={c.story_count}
                  variant={variantFor(i)}
                  onPress={() => selectCategory(c.slug)}
                />
              ))}
            </View>
          </>
        )}
      </ScrollView>
    </SafeAreaView>
  );
}

function CategoryCard({
  name,
  count,
  variant,
  onPress,
}: {
  name: string;
  count: number;
  variant: CoverVariant;
  onPress: () => void;
}) {
  const { fonts } = useTheme();
  const [c1, c2] = coverGradients[variant] ?? coverGradients.purple;

  return (
    <Pressable style={styles.categoryCard} onPress={onPress}>
      <LinearGradient
        colors={[c1, c2]}
        start={{ x: 0, y: 0 }}
        end={{ x: 1, y: 1 }}
        style={styles.categoryTile}
      >
        <View style={styles.categoryInfo}>
          <Text style={[styles.categoryName, { fontFamily: fonts.headingSemi }]}>{name}</Text>
          <Text style={[styles.categoryCount, { fontFamily: fonts.bodyMedium }]}>{formatCount(count)}</Text>
        </View>
        <View style={[styles.miniBook, { backgroundColor: 'rgba(255,255,255,0.18)' }]} />
      </LinearGradient>
    </Pressable>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1 },
  content: { paddingBottom: 40, paddingTop: 8 },
  heading: { fontSize: 30, paddingHorizontal: 22 },
  sub: { fontSize: 14, paddingHorizontal: 22, marginTop: 4, marginBottom: 18 },
  search: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
    marginHorizontal: 22,
    borderRadius: 14,
    paddingHorizontal: 16,
    height: 48,
    marginBottom: 18,
  },
  searchInput: { flex: 1, fontSize: 14 },
  filterRow: { flexDirection: 'row', paddingHorizontal: 22, marginBottom: 8 },
  chipRail: { paddingHorizontal: 22, gap: 8, paddingBottom: 10 },
  chip: { borderWidth: 1, borderRadius: 999, paddingHorizontal: 14, paddingVertical: 7 },
  chipText: { fontSize: 12 },
  tagWrap: { marginTop: 4 },
  tagLabel: { fontSize: 9.5, letterSpacing: 1.1, paddingHorizontal: 22, marginBottom: 6 },
  tagChip: { borderWidth: 1, borderRadius: 8, paddingHorizontal: 11, paddingVertical: 6 },
  tagChipText: { fontSize: 11.5 },
  back: { flexDirection: 'row', alignItems: 'center', gap: 2 },
  backText: { fontSize: 13 },
  resultsCount: { fontSize: 12, paddingHorizontal: 22, marginBottom: 10 },
  resultsGrid: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    gap: 12,
    paddingHorizontal: 22,
  },
  gridCard: { marginRight: 0 },
  loadingRow: { alignItems: 'center', paddingVertical: 30 },
  empty: { fontSize: 14, textAlign: 'center', paddingVertical: 30 },
  grid: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    justifyContent: 'space-between',
    paddingHorizontal: 22,
    gap: 12,
    marginBottom: 6,
  },
  categoryCard: { width: '48%' },
  categoryTile: {
    height: 108,
    borderRadius: 18,
    padding: 14,
    justifyContent: 'flex-end',
    overflow: 'hidden',
  },
  categoryInfo: { zIndex: 1 },
  categoryName: { color: '#FFFFFF', fontSize: 17 },
  categoryCount: { color: 'rgba(255,255,255,0.8)', fontSize: 12, marginTop: 2 },
  miniBook: {
    position: 'absolute',
    right: -14,
    bottom: -10,
    width: 56,
    height: 80,
    borderRadius: 8,
    transform: [{ rotate: '12deg' }],
  },
});


