import React, { useCallback, useState } from 'react';
import { ActivityIndicator, Pressable, ScrollView, StyleSheet, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useFocusEffect } from '@react-navigation/native';
import type { NativeStackScreenProps } from '@react-navigation/native-stack';
import { useTheme } from '../theme/ThemeContext';
import { useToast } from '../toast/ToastContext';
import { Avatar } from '../components/Avatar';
import { ChevronLeftIcon } from '../components/Icon';
import { fetchBlockedUsers, unblockUser, type BlockedUser } from '../services/api';
import type { RootStackParamList } from '../navigation/types';

type Props = NativeStackScreenProps<RootStackParamList, 'BlockedUsers'>;

export function BlockedUsersScreen({ navigation }: Props) {
  const { colors, fonts } = useTheme();
  const { showToast } = useToast();

  const [blocked, setBlocked] = useState<BlockedUser[] | null>(null);
  const [busy, setBusy] = useState<string | null>(null);

  const load = useCallback(async () => {
    try {
      const res = await fetchBlockedUsers();
      setBlocked(res.data);
    } catch {
      setBlocked([]);
    }
  }, []);

  useFocusEffect(
    useCallback(() => {
      load();
    }, [load]),
  );

  const unblock = async (user: BlockedUser) => {
    if (busy) {
      return;
    }
    setBusy(user.uuid);
    try {
      const res = await unblockUser(user.type, user.target_id);
      setBlocked(res.data);
      showToast(`${user.name} unblocked`, 'success');
    } catch {
      showToast('Could not unblock this user', 'error');
    } finally {
      setBusy(null);
    }
  };

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: colors.bg }]} edges={['top', 'bottom']}>
      <View style={styles.topBar}>
        <Pressable style={styles.backBtn} onPress={() => navigation.goBack()}>
          <ChevronLeftIcon size={24} color={colors.text} />
        </Pressable>
        <Text style={[styles.topTitle, { color: colors.text, fontFamily: fonts.bodySemi }]}>Blocked users</Text>
        <View style={styles.backBtn} />
      </View>

      {blocked === null ? (
        <View style={styles.center}>
          <ActivityIndicator size="large" color={colors.purple} />
        </View>
      ) : (
        <ScrollView showsVerticalScrollIndicator={false} contentContainerStyle={styles.content}>
          <Text style={[styles.intro, { color: colors.muted, fontFamily: fonts.body }]}>
            Blocked accounts cannot interact with you on Inkwell.
          </Text>

          {blocked.map((u) => (
            <View
              key={u.uuid}
              style={[styles.row, { backgroundColor: colors.card, borderColor: colors.border }]}
            >
              <Avatar name={u.name} avatar={u.avatar} size={40} shadow={false} />
              <View style={styles.rowText}>
                <Text style={[styles.name, { color: colors.text, fontFamily: fonts.bodySemi }]}>{u.name}</Text>
                <Text style={[styles.type, { color: colors.muted, fontFamily: fonts.body }]}>{u.type}</Text>
              </View>
              <Pressable
                style={[styles.unblockBtn, { borderColor: colors.purple, opacity: busy === u.uuid ? 0.6 : 1 }]}
                onPress={() => unblock(u)}
                disabled={busy === u.uuid}
              >
                <Text style={[styles.unblockText, { color: colors.purple, fontFamily: fonts.bodySemi }]}>
                  {busy === u.uuid ? '…' : 'Unblock'}
                </Text>
              </Pressable>
            </View>
          ))}

          {blocked.length === 0 && (
            <View style={styles.empty}>
              <Text style={[styles.emptyText, { color: colors.muted, fontFamily: fonts.body }]}>
                You have not blocked anyone.
              </Text>
            </View>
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
  backBtn: { width: 40, height: 40, alignItems: 'center', justifyContent: 'center' },
  topTitle: { fontSize: 16 },
  content: { paddingHorizontal: 20, paddingBottom: 40, gap: 10 },
  intro: { fontSize: 12.5, lineHeight: 19, marginTop: 4, marginBottom: 4 },
  row: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
    borderWidth: 1,
    borderRadius: 14,
    padding: 12,
  },
  rowText: { flex: 1 },
  name: { fontSize: 14 },
  type: { fontSize: 11, marginTop: 2, textTransform: 'capitalize' },
  unblockBtn: { borderWidth: 1, borderRadius: 999, paddingHorizontal: 14, paddingVertical: 7 },
  unblockText: { fontSize: 12 },
  empty: { paddingVertical: 40, alignItems: 'center' },
  emptyText: { fontSize: 13 },
});
