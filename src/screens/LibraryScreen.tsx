import React, { useCallback, useState } from 'react';
import {
  ActivityIndicator,
  Alert,
  Modal,
  Pressable,
  RefreshControl,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  View,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useFocusEffect, useNavigation } from '@react-navigation/native';
import type { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { useTheme } from '../theme/ThemeContext';
import { useToast } from '../toast/ToastContext';
import { BookCover } from '../components/BookCover';
import { ProgressBar } from '../components/ProgressBar';
import { BookIcon, BookmarkIcon, ChevronRightIcon, PlusIcon } from '../components/Icon';
import {
  createReadingList,
  deleteReadingList,
  fetchLibrary,
  fetchReadingList,
  type ChapterBookmark,
  type LibraryData,
  type LibraryItem,
  type ReadingList,
  type ReadingListDetail,
} from '../services/api';
import type { RootStackParamList } from '../navigation/types';

type Tab = 'reading' | 'saved' | 'done' | 'favorites' | 'chapters' | 'lists' | 'history';

const TABS: { key: Tab; label: string }[] = [
  { key: 'reading', label: 'Reading' },
  { key: 'saved', label: 'Saved' },
  { key: 'done', label: 'Completed' },
  { key: 'favorites', label: 'Favorites' },
  { key: 'chapters', label: 'Chapters' },
  { key: 'lists', label: 'Lists' },
  { key: 'history', label: 'History' },
];

const EMPTY: Record<Tab, string> = {
  reading: 'Nothing you are currently reading.',
  saved: 'No saved stories yet. Tap the bookmark on any story.',
  done: 'No finished stories yet.',
  favorites: 'No favorites yet. Tap the heart on a story.',
  chapters: 'No bookmarked chapters yet.',
  lists: 'No reading lists yet. Create one to organise stories.',
  history: 'Your reading history will appear here.',
};

export function LibraryScreen() {
  const { colors, fonts } = useTheme();
  const { showToast } = useToast();
  const navigation = useNavigation<NativeStackNavigationProp<RootStackParamList>>();

  const [tab, setTab] = useState<Tab>('reading');
  const [data, setData] = useState<LibraryData | null>(null);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [error, setError] = useState<string | null>(null);

  const [creating, setCreating] = useState(false);
  const [newName, setNewName] = useState('');
  const [savingList, setSavingList] = useState(false);
  const [openList, setOpenList] = useState<ReadingListDetail | null>(null);
  const [loadingList, setLoadingList] = useState(false);

  const load = useCallback(
    async (mode: 'initial' | 'refresh' = 'initial') => {
      if (mode === 'refresh') {
        setRefreshing(true);
      } else {
        setLoading(true);
      }
      try {
        const res = await fetchLibrary();
        setData(res.data);
        setError(null);
      } catch (e) {
        setError(e instanceof Error ? e.message : 'Could not load your library');
        if (mode === 'refresh') {
          showToast('Could not refresh your library', 'error');
        }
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

  const openStory = (story: LibraryItem | { uuid: string; title: string; author: string; genre: string }) =>
    navigation.navigate('StoryDetail', { story: story as LibraryItem });

  const createList = async () => {
    const name = newName.trim();
    if (!name || savingList) {
      return;
    }
    setSavingList(true);
    try {
      const res = await createReadingList({ name });
      setData((d) => (d ? { ...d, lists: res.data.lists } : d));
      setNewName('');
      setCreating(false);
      showToast('List created', 'success');
    } catch (e) {
      showToast(e instanceof Error ? e.message : 'Could not create the list', 'error');
    } finally {
      setSavingList(false);
    }
  };

  const removeList = (list: ReadingList) => {
    Alert.alert('Delete list?', `"${list.name}" will be removed. Stories stay in your library.`, [
      { text: 'Cancel', style: 'cancel' },
      {
        text: 'Delete',
        style: 'destructive',
        onPress: async () => {
          try {
            const res = await deleteReadingList(list.uuid);
            setData((d) => (d ? { ...d, lists: res.data.lists } : d));
            showToast('List deleted', 'success');
          } catch {
            showToast('Could not delete the list', 'error');
          }
        },
      },
    ]);
  };

  const viewList = async (list: ReadingList) => {
    setLoadingList(true);
    setOpenList({
      uuid: list.uuid,
      name: list.name,
      description: list.description,
      visibility: list.visibility,
      stories: [],
    });
    try {
      const res = await fetchReadingList(list.uuid);
      setOpenList(res.data.list);
    } catch {
      showToast('Could not load that list', 'error');
      setOpenList(null);
    } finally {
      setLoadingList(false);
    }
  };

  const bookmarkChapter = (b: ChapterBookmark) =>
    navigation.navigate('Reader', {
      story: {
        uuid: b.story_uuid,
        title: b.story_title,
        author: '',
        genre: '',
        cover: b.cover,
        chapter_count: 0,
      } as unknown as LibraryItem,
      initialChapter: b.chapter_number,
    });

  const visibleBooks: LibraryItem[] =
    tab === 'reading'
      ? data?.reading ?? []
      : tab === 'done'
        ? data?.done ?? []
        : tab === 'saved'
          ? data?.saved ?? []
          : tab === 'favorites'
            ? data?.favorites ?? []
            : tab === 'history'
              ? [...(data?.reading ?? []), ...(data?.done ?? [])]
              : [];

  const chapterBookmarks = data?.chapter_bookmarks ?? [];
  const lists = data?.lists ?? [];

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: colors.bg }]} edges={['top']}>
      <Text style={[styles.heading, { color: colors.text, fontFamily: fonts.heading }]}>Library</Text>

      <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.tabs}>
        {TABS.map((t) => {
          const active = tab === t.key;
          return (
            <Pressable
              key={t.key}
              style={[styles.tab, { backgroundColor: active ? colors.purple : colors.chip }]}
              onPress={() => setTab(t.key)}
            >
              <Text style={[styles.tabText, { color: active ? '#fff' : colors.muted, fontFamily: fonts.bodySemi }]}>
                {t.label}
              </Text>
            </Pressable>
          );
        })}
      </ScrollView>

      {loading && !data ? (
        <View style={styles.center}>
          <ActivityIndicator size="large" color={colors.purple} />
        </View>
      ) : error && !data ? (
        <View style={styles.center}>
          <Text style={[styles.empty, { color: colors.muted, fontFamily: fonts.body }]}>{error}</Text>
          <Pressable style={[styles.retry, { backgroundColor: colors.purple }]} onPress={() => load('initial')}>
            <Text style={[styles.retryText, { color: colors.onPrimary, fontFamily: fonts.bodySemi }]}>Retry</Text>
          </Pressable>
        </View>
      ) : (
        <ScrollView
          showsVerticalScrollIndicator={false}
          contentContainerStyle={styles.content}
          refreshControl={
            <RefreshControl refreshing={refreshing} onRefresh={() => load('refresh')} tintColor={colors.purple} />
          }
        >
          {tab === 'lists' ? (
            <>
              <Pressable
                style={[styles.newListBtn, { borderColor: colors.purple }]}
                onPress={() => setCreating(true)}
              >
                <PlusIcon size={16} color={colors.purple} />
                <Text style={[styles.newListText, { color: colors.purple, fontFamily: fonts.bodySemi }]}>
                  New list
                </Text>
              </Pressable>

              {lists.map((list) => (
                <Pressable
                  key={list.uuid}
                  style={[styles.listRow, { backgroundColor: colors.card, borderColor: colors.border }]}
                  onPress={() => viewList(list)}
                  onLongPress={() => removeList(list)}
                >
                  <View style={[styles.listIcon, { backgroundColor: colors.chip }]}>
                    <BookIcon size={18} color={colors.purple} />
                  </View>
                  <View style={styles.flex}>
                    <Text style={[styles.title, { color: colors.text, fontFamily: fonts.headingSemi }]}>
                      {list.name}
                    </Text>
                    <Text style={[styles.author, { color: colors.muted, fontFamily: fonts.body }]}>
                      {list.item_count} {list.item_count === 1 ? 'story' : 'stories'} · {list.visibility}
                    </Text>
                  </View>
                  <ChevronRightIcon size={18} color={colors.muted} />
                </Pressable>
              ))}

              {lists.length === 0 && (
                <View style={styles.emptyWrap}>
                  <View style={[styles.emptyIcon, { backgroundColor: colors.chip }]}>
                    <BookIcon size={26} color={colors.purple} />
                  </View>
                  <Text style={[styles.empty, { color: colors.muted, fontFamily: fonts.body }]}>
                    {EMPTY.lists}
                  </Text>
                </View>
              )}
            </>
          ) : tab === 'chapters' ? (
            chapterBookmarks.length === 0 ? (
              <EmptyState message={EMPTY.chapters} />
            ) : (
              chapterBookmarks.map((b) => (
                <Pressable
                  key={b.uuid}
                  style={[styles.row, { backgroundColor: colors.card, borderColor: colors.border }]}
                  onPress={() => bookmarkChapter(b)}
                >
                  <BookCover variant={b.cover} title={b.story_title} width={52} height={76} rounded={9} />
                  <View style={styles.info}>
                    <Text style={[styles.title, { color: colors.text, fontFamily: fonts.headingSemi }]} numberOfLines={1}>
                      {b.story_title}
                    </Text>
                    <Text style={[styles.author, { color: colors.muted, fontFamily: fonts.bodyMedium }]} numberOfLines={1}>
                      Ch. {b.chapter_number} · {b.chapter_title}
                    </Text>
                    <View style={styles.savedRow}>
                      <BookmarkIcon size={14} color={colors.purple} />
                      <Text style={[styles.pct, { color: colors.muted, fontFamily: fonts.bodyMedium }]}>
                        Bookmarked chapter
                      </Text>
                    </View>
                  </View>
                </Pressable>
              ))
            )
          ) : visibleBooks.length === 0 ? (
            <EmptyState message={EMPTY[tab]} />
          ) : (
            visibleBooks.map((book, index) => (
              <LibraryRow
                key={`${book.uuid}-${index}`}
                book={book}
                onPress={() => openStory(book)}
                onAuthorPress={() =>
                  navigation.navigate('WriterProfile', { writerUuid: book.writer_uuid, penName: book.author })
                }
              />
            ))
          )}
        </ScrollView>
      )}

      {/* Create list */}
      <Modal visible={creating} transparent animationType="fade" onRequestClose={() => setCreating(false)}>
        <Pressable style={styles.backdrop} onPress={() => setCreating(false)} />
        <View style={[styles.dialog, { backgroundColor: colors.card, borderColor: colors.border }]}>
          <Text style={[styles.dialogTitle, { color: colors.text, fontFamily: fonts.headingSemi }]}>
            New reading list
          </Text>
          <TextInput
            style={[styles.input, { color: colors.text, borderColor: colors.border, backgroundColor: colors.bg }]}
            placeholder="e.g. Autumn reads"
            placeholderTextColor={colors.muted}
            value={newName}
            onChangeText={setNewName}
            autoFocus
          />
          <View style={styles.dialogActions}>
            <Pressable
              style={[styles.dialogBtn, { borderColor: colors.border, backgroundColor: colors.card }]}
              onPress={() => setCreating(false)}
            >
              <Text style={[styles.dialogBtnText, { color: colors.text, fontFamily: fonts.bodyMedium }]}>Cancel</Text>
            </Pressable>
            <Pressable
              style={[styles.dialogBtn, { borderColor: colors.purple, backgroundColor: colors.purple }]}
              onPress={createList}
              disabled={savingList}
            >
              <Text style={[styles.dialogBtnText, { color: colors.onPrimary, fontFamily: fonts.bodySemi }]}>
                {savingList ? 'Creating…' : 'Create'}
              </Text>
            </Pressable>
          </View>
        </View>
      </Modal>

      {/* List detail */}
      <Modal visible={openList !== null} animationType="slide" onRequestClose={() => setOpenList(null)}>
        <SafeAreaView style={[styles.safe, { backgroundColor: colors.bg }]} edges={['top', 'bottom']}>
          <View style={styles.sheetTop}>
            <Pressable onPress={() => setOpenList(null)} hitSlop={8}>
              <Text style={[styles.sheetClose, { color: colors.purple, fontFamily: fonts.bodySemi }]}>Done</Text>
            </Pressable>
            <Text style={[styles.sheetTitle, { color: colors.text, fontFamily: fonts.headingSemi }]} numberOfLines={1}>
              {openList?.name ?? 'List'}
            </Text>
            <View style={{ width: 44 }} />
          </View>
          {loadingList ? (
            <View style={styles.center}>
              <ActivityIndicator color={colors.purple} />
            </View>
          ) : (
            <ScrollView contentContainerStyle={styles.content}>
              {(openList?.stories ?? []).map((s) => (
                <LibraryRow
                  key={s.uuid}
                  book={s as LibraryItem}
                  onPress={() => {
                    setOpenList(null);
                    navigation.navigate('StoryDetail', { story: s });
                  }}
                />
              ))}
              {(openList?.stories ?? []).length === 0 && (
                <EmptyState message="This list is empty. Open a story and add it to a list." />
              )}
            </ScrollView>
          )}
        </SafeAreaView>
      </Modal>
    </SafeAreaView>
  );
}

function EmptyState({ message }: { message: string }) {
  const { colors, fonts } = useTheme();
  return (
    <View style={styles.emptyWrap}>
      <View style={[styles.emptyIcon, { backgroundColor: colors.chip }]}>
        <BookIcon size={26} color={colors.purple} />
      </View>
      <Text style={[styles.empty, { color: colors.muted, fontFamily: fonts.body }]}>{message}</Text>
    </View>
  );
}

function LibraryRow({
  book,
  onPress,
  onAuthorPress,
}: {
  book: LibraryItem;
  onPress: () => void;
  onAuthorPress?: () => void;
}) {
  const { colors, fonts } = useTheme();
  const hasProgress = book.progress !== undefined && book.progress !== null;

  return (
    <Pressable onPress={onPress} style={[styles.row, { backgroundColor: colors.card, borderColor: colors.border }]}>
      <BookCover variant={book.cover} title={book.title} width={58} height={84} rounded={9} style={styles.cover} />
      <View style={styles.info}>
        <Text style={[styles.title, { color: colors.text, fontFamily: fonts.headingSemi }]} numberOfLines={1}>
          {book.title}
        </Text>
        <Pressable onPress={onAuthorPress} hitSlop={6}>
          <Text
            style={[styles.author, { color: onAuthorPress ? colors.purple : colors.muted, fontFamily: fonts.bodyMedium }]}
            numberOfLines={1}
          >
            {book.author} · {book.genre}
          </Text>
        </Pressable>
        {hasProgress ? (
          <>
            <ProgressBar progress={book.progress ?? 0} height={5} />
            <Text style={[styles.pct, { color: colors.muted, fontFamily: fonts.bodyMedium }]}>
              {book.progress === 100 ? 'Finished' : `${Math.round(book.progress ?? 0)}%`}
            </Text>
          </>
        ) : (
          <View style={styles.savedRow}>
            <BookmarkIcon size={14} color={colors.purple} />
            <Text style={[styles.pct, { color: colors.muted, fontFamily: fonts.bodyMedium }]}>Saved to library</Text>
          </View>
        )}
      </View>
    </Pressable>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1 },
  flex: { flex: 1 },
  center: { flex: 1, alignItems: 'center', justifyContent: 'center', paddingVertical: 40 },
  heading: { fontSize: 30, paddingHorizontal: 22, paddingTop: 8, paddingBottom: 14 },
  tabs: { flexDirection: 'row', gap: 8, paddingHorizontal: 22, paddingBottom: 16 },
  tab: { paddingHorizontal: 16, paddingVertical: 9, borderRadius: 999 },
  tabText: { fontSize: 12.5 },
  content: { paddingHorizontal: 22, paddingBottom: 40, gap: 12 },
  row: { flexDirection: 'row', gap: 14, borderRadius: 16, borderWidth: 1, padding: 12 },
  cover: { shadowOpacity: 0.18, elevation: 3 },
  info: { flex: 1, justifyContent: 'space-between', paddingVertical: 2 },
  title: { fontSize: 15 },
  author: { fontSize: 12, marginBottom: 6 },
  pct: { fontSize: 11, marginTop: 5 },
  savedRow: { flexDirection: 'row', alignItems: 'center', gap: 6, marginTop: 6 },
  empty: { textAlign: 'center', fontSize: 14, paddingHorizontal: 24 },
  emptyWrap: { alignItems: 'center', marginTop: 50, gap: 12 },
  emptyIcon: { width: 56, height: 56, borderRadius: 18, alignItems: 'center', justifyContent: 'center' },
  retry: { marginTop: 16, paddingHorizontal: 22, paddingVertical: 10, borderRadius: 12 },
  retryText: { fontSize: 14 },
  newListBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 7,
    borderWidth: 1,
    borderStyle: 'dashed',
    borderRadius: 12,
    paddingVertical: 12,
  },
  newListText: { fontSize: 13 },
  listRow: { flexDirection: 'row', alignItems: 'center', gap: 12, borderWidth: 1, borderRadius: 14, padding: 13 },
  listIcon: { width: 38, height: 38, borderRadius: 12, alignItems: 'center', justifyContent: 'center' },
  backdrop: { ...StyleSheet.absoluteFillObject, backgroundColor: 'rgba(0,0,0,0.4)' },
  dialog: {
    position: 'absolute',
    left: 22,
    right: 22,
    top: '30%',
    borderRadius: 16,
    borderWidth: 1,
    padding: 20,
    gap: 14,
  },
  dialogTitle: { fontSize: 16 },
  input: { borderWidth: 1, borderRadius: 10, paddingHorizontal: 13, paddingVertical: 11, fontSize: 14 },
  dialogActions: { flexDirection: 'row', gap: 10 },
  dialogBtn: { flex: 1, borderWidth: 1, borderRadius: 10, paddingVertical: 11, alignItems: 'center' },
  dialogBtnText: { fontSize: 13 },
  sheetTop: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: 20,
    paddingVertical: 12,
  },
  sheetClose: { fontSize: 14 },
  sheetTitle: { fontSize: 16, flex: 1, textAlign: 'center' },
});
