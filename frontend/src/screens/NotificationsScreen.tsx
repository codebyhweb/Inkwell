import React, { useCallback, useState } from 'react';
import { ActivityIndicator, FlatList, Pressable, StyleSheet, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useFocusEffect, useNavigation } from '@react-navigation/native';
import { useTheme } from '../theme/ThemeContext';
import {
  BellIcon,
  BookIcon,
  ChevronLeftIcon,
  CrownIcon,
  HeartIcon,
  StarIcon,
} from '../components/Icon';
import { fetchNotifications, markNotificationsRead, type AppNotification } from '../services/api';

/** "3h ago" style timestamp label. */
function timeAgo(iso: string): string {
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

function titleFor(n: AppNotification): string {
  const d = n.data;
  switch (n.type) {
    case 'new_chapter':
      return `${d.story_title ?? 'A story'} has a new chapter`;
    case 'follow':
      return `${d.writer_name ?? n.actor_name ?? 'A writer'} started following you`;
    case 'badge_earned':
      return `You earned the ${d.badge_name ?? 'new'} badge`;
    case 'premium':
      return 'Readora Premium is live';
    case 'welcome':
      return 'Welcome to Readora';
    default:
      return 'New update';
  }
}

function bodyFor(n: AppNotification): string {
  const d = n.data;
  switch (n.type) {
    case 'new_chapter':
      return `Chapter ${d.chapter_number ?? '—'} is out now`;
    case 'badge_earned':
      return `Keep it up — your shelf is growing`;
    case 'welcome':
      return String(d.message ?? 'Your next favorite story is waiting.');
    default:
      return '';
  }
}

function iconFor(type: string) {
  switch (type) {
    case 'new_chapter':
      return BookIcon;
    case 'follow':
      return HeartIcon;
    case 'badge_earned':
      return StarIcon;
    case 'premium':
      return CrownIcon;
    default:
      return BellIcon;
  }
}

export function NotificationsScreen() {
  const { colors, fonts } = useTheme();
  const navigation = useNavigation();
  const [items, setItems] = useState<AppNotification[] | null>(null);

  useFocusEffect(
    useCallback(() => {
      let active = true;
      fetchNotifications()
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

  const unread = items?.filter((n) => !n.is_read).length ?? 0;

  const markOne = async (uuid: string) => {
    setItems((prev) => prev?.map((n) => (n.uuid === uuid ? { ...n, is_read: true } : n)) ?? null);
    try {
      await markNotificationsRead([uuid]);
    } catch {
      // non-fatal
    }
  };

  const markAll = async () => {
    setItems((prev) => prev?.map((n) => ({ ...n, is_read: true })) ?? null);
    try {
      await markNotificationsRead();
    } catch {
      // non-fatal
    }
  };

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: colors.bg }]} edges={['top', 'bottom']}>
      <View style={styles.topBar}>
        <Pressable style={styles.topBtn} onPress={() => navigation.goBack()}>
          <ChevronLeftIcon size={24} color={colors.text} />
        </Pressable>
        <Text style={[styles.topTitle, { color: colors.text, fontFamily: fonts.bodySemi }]}>Notifications</Text>
        {unread > 0 ? (
          <Pressable style={styles.topBtn} onPress={markAll} hitSlop={6}>
            <Text style={[styles.markAll, { color: colors.purple, fontFamily: fonts.bodyMedium }]}>Mark all</Text>
          </Pressable>
        ) : (
          <View style={styles.topBtn} />
        )}
      </View>

      {items === null ? (
        <View style={styles.center}>
          <ActivityIndicator size="large" color={colors.purple} />
        </View>
      ) : (
        <FlatList
          data={items}
          keyExtractor={(n) => n.uuid}
          contentContainerStyle={styles.list}
          showsVerticalScrollIndicator={false}
          ListEmptyComponent={
            <View style={styles.empty}>
              <BellIcon size={34} color={colors.muted} />
              <Text style={[styles.emptyText, { color: colors.muted, fontFamily: fonts.body }]}>
                No notifications yet.
              </Text>
            </View>
          }
          renderItem={({ item }) => {
            const Icon = iconFor(item.type);
            const tinted = !item.is_read;
            return (
              <Pressable
                style={[
                  styles.row,
                  { backgroundColor: colors.card, borderColor: colors.border },
                  tinted && { backgroundColor: colors.chip },
                ]}
                onPress={() => markOne(item.uuid)}
              >
                <View
                  style={[
                    styles.iconTile,
                    { backgroundColor: tinted ? 'rgba(176,137,104,0.16)' : 'rgba(138,122,107,0.1)' },
                  ]}
                >
                  <Icon size={20} color={tinted ? colors.lav : colors.muted} />
                </View>
                <View style={styles.rowBody}>
                  <Text
                    style={[styles.rowTitle, { color: colors.text, fontFamily: fonts.bodyMedium }]}
                    numberOfLines={2}
                  >
                    {titleFor(item)}
                  </Text>
                  {bodyFor(item) !== '' && (
                    <Text style={[styles.rowBodyText, { color: colors.muted, fontFamily: fonts.body }]} numberOfLines={1}>
                      {bodyFor(item)}
                    </Text>
                  )}
                  <Text style={[styles.rowTime, { color: colors.muted, fontFamily: fonts.body }]}>{timeAgo(item.created_at)}</Text>
                </View>
                {tinted ? <View style={[styles.dot, { backgroundColor: colors.lav }]} /> : null}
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
  topBtn: { minWidth: 60, alignItems: 'center', justifyContent: 'center', paddingVertical: 8 },
  topTitle: { fontSize: 15 },
  markAll: { fontSize: 13 },
  list: { paddingHorizontal: 18, paddingBottom: 32, paddingTop: 6, gap: 10 },
  row: {
    flexDirection: 'row',
    alignItems: 'center',
    borderRadius: 16,
    borderWidth: 1,
    padding: 14,
    gap: 12,
  },
  iconTile: {
    width: 42,
    height: 42,
    borderRadius: 14,
    alignItems: 'center',
    justifyContent: 'center',
  },
  rowBody: { flex: 1 },
  rowTitle: { fontSize: 13, lineHeight: 18 },
  rowBodyText: { fontSize: 12, marginTop: 2 },
  rowTime: { fontSize: 11, marginTop: 4 },
  dot: { width: 8, height: 8, borderRadius: 4 },
  empty: { alignItems: 'center', paddingTop: 80, gap: 12 },
  emptyText: { fontSize: 14 },
});
