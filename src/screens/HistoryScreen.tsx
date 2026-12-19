import React, { useCallback, useState } from 'react';
import { ActivityIndicator, FlatList, Pressable, StyleSheet, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useFocusEffect, useNavigation } from '@react-navigation/native';
import type { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { useTheme } from '../theme/ThemeContext';
import { BookCover } from '../components/BookCover';
import { BookIcon, ChevronLeftIcon } from '../components/Icon';
import { fetchHistory, type HistoryItem } from '../services/api';
import type { RootStackParamList } from '../navigation/types';

function timeAgo(iso: string | null): string {
  if (!iso) return '';
  const then = new Date(iso.replace(' ', 'T')).getTime();
  const diff = Date.now() - then;
  const min = Math.floor(diff / 60000);
  if (min < 1) return 'Just now';
  if (min < 60) return `${min}m ago`;
  const h = Math.floor(min / 60);
  if (h < 24) return `${h}h ago`;
  const d = Math.floor(h / 24);
  if (d < 7) return `${d}d ago`;
  return new Date(iso.replace(' ', 'T')).toLocaleDateString();
}

export function HistoryScreen() {
  const { colors, fonts } = useTheme();
  const navigation = useNavigation<NativeStackNavigationProp<RootStackParamList>>();
  const [items, setItems] = useState<HistoryItem[] | null>(null);

  useFocusEffect(
    useCallback(() => {
      let active = true;
      fetchHistory()
        .then((r) => {
          if (active) {
            setItems(r.data);
          }
        })
        .catch(() => {
          if (active) {
            setItems([]);
          }
        });
      return () => {
        active = false;
      };
    }, []),
  );

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: colors.bg }]} edges={['top', 'bottom']}>
      <View style={styles.topBar}>
        <Pressable style={styles.topBtn} onPress={() => navigation.goBack()}>
          <ChevronLeftIcon size={24} color={colors.text} />
        </Pressable>
        <Text style={[styles.topTitle, { color: colors.text, fontFamily: fonts.bodySemi }]}>Reading history</Text>
        <View style={styles.topBtn} />
      </View>

      {items === null ? (
        <View style={styles.center}>
          <ActivityIndicator size="large" color={colors.purple} />
        </View>
      ) : (
        <FlatList
          data={items}
          keyExtractor={(s) => s.uuid}
          contentContainerStyle={styles.list}
          showsVerticalScrollIndicator={false}
          ListEmptyComponent={
            <View style={styles.empty}>
              <BookIcon size={34} color={colors.muted} />
              <Text style={[styles.emptyText, { color: colors.muted, fontFamily: fonts.body }]}>
                No reading history yet.
              </Text>
            </View>
          }
          renderItem={({ item }) => {
            const pct = Math.round(item.progress);
            const finished = pct >= 100;
            return (
              <Pressable
                style={[styles.row, { backgroundColor: colors.card, borderColor: colors.border }]}
                onPress={() => navigation.navigate('StoryDetail', { story: item })}
              >
                <BookCover variant={item.cover} title={item.title} width={56} height={80} rounded={10} />
                <View style={styles.info}>
                  <Text style={[styles.genre, { color: colors.purple, fontFamily: fonts.bodySemi }]}>
                    {(item.genre || '').toUpperCase()}
                  </Text>
                  <Text style={[styles.title, { color: colors.text, fontFamily: fonts.headingSemi }]} numberOfLines={1}>
                    {item.title}
                  </Text>
                  <Text style={[styles.author, { color: colors.muted, fontFamily: fonts.body }]} numberOfLines={1}>
                    {item.author}
                  </Text>
                  <View style={styles.metaRow}>
                    <Text style={[styles.meta, { color: colors.muted, fontFamily: fonts.bodyMedium }]}>
                      {finished ? 'Finished' : `Chapter ${item.chapter_number || 1}`} · {pct}%
                    </Text>
                    {item.last_read_at ? (
                      <Text style={[styles.meta, { color: colors.muted, fontFamily: fonts.body }]}>
                        {timeAgo(item.last_read_at)}
                      </Text>
                    ) : null}
                  </View>
                  <View style={[styles.bar, { backgroundColor: colors.chip }]}>
                    <View style={[styles.fill, { width: `${pct}%`, backgroundColor: finished ? colors.gold : colors.lav }]} />
                  </View>
                </View>
              </Pressable>
            );
          }}
        />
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
  topBtn: { width: 60, alignItems: 'center', justifyContent: 'center' },
  topTitle: { fontSize: 15 },
  list: { paddingHorizontal: 18, paddingBottom: 32, paddingTop: 6, gap: 12 },
  row: {
    flexDirection: 'row',
    borderRadius: 16,
    borderWidth: 1,
    padding: 12,
    gap: 14,
  },
  info: { flex: 1, justifyContent: 'center' },
  genre: { fontSize: 10, letterSpacing: 0.6 },
  title: { fontSize: 15, marginTop: 2 },
  author: { fontSize: 12, marginTop: 2 },
  metaRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    marginTop: 6,
  },
  meta: { fontSize: 11 },
  bar: { height: 4, borderRadius: 2, marginTop: 6, overflow: 'hidden' },
  fill: { height: '100%', borderRadius: 2 },
  empty: { alignItems: 'center', paddingTop: 80, gap: 12 },
  emptyText: { fontSize: 14 },
});
