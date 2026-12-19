import React, { useCallback, useState } from 'react';
import { ActivityIndicator, Pressable, ScrollView, StyleSheet, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useFocusEffect } from '@react-navigation/native';
import type { NativeStackScreenProps } from '@react-navigation/native-stack';
import { useTheme } from '../theme/ThemeContext';
import { ChevronLeftIcon, ChevronRightIcon } from '../components/Icon';
import { fetchClubs, type Club } from '../services/api';
import type { RootStackParamList } from '../navigation/types';

type Props = NativeStackScreenProps<RootStackParamList, 'Clubs'>;

export function ClubsScreen({ navigation }: Props) {
  const { colors, fonts } = useTheme();
  const [clubs, setClubs] = useState<Club[] | null>(null);

  useFocusEffect(
    useCallback(() => {
      let active = true;
      fetchClubs()
        .then((r) => {
          if (active) {
            setClubs(r.data.clubs);
          }
        })
        .catch(() => {
          if (active) {
            setClubs([]);
          }
        });
      return () => {
        active = false;
      };
    }, []),
  );

  const joinedCount = clubs?.filter((c) => c.joined).length ?? 0;

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: colors.bg }]} edges={['top', 'bottom']}>
      <View style={styles.topBar}>
        <Pressable style={styles.topBtn} onPress={() => navigation.goBack()}>
          <ChevronLeftIcon size={24} color={colors.text} />
        </Pressable>
        <Text style={[styles.topTitle, { color: colors.text, fontFamily: fonts.bodySemi }]}>Book clubs</Text>
        <View style={styles.topBtn} />
      </View>

      {clubs === null ? (
        <View style={styles.center}>
          <ActivityIndicator size="large" color={colors.purple} />
        </View>
      ) : (
        <ScrollView showsVerticalScrollIndicator={false} contentContainerStyle={styles.content}>
          <Text style={[styles.intro, { color: colors.muted, fontFamily: fonts.body }]}>
            {joinedCount > 0
              ? `You are a member of ${joinedCount} ${joinedCount === 1 ? 'club' : 'clubs'}.`
              : 'Find a club and read along with other readers.'}
          </Text>

          {clubs.map((c) => (
            <Pressable
              key={c.uuid}
              style={[styles.card, { backgroundColor: colors.card, borderColor: colors.border }]}
              onPress={() => navigation.navigate('ClubDetail', { clubUuid: c.uuid, clubName: c.name })}
            >
              <View style={styles.cardHead}>
                <View style={[styles.avatarTile, { backgroundColor: colors.chip }]}>
                  <Text style={[styles.avatarLetter, { color: colors.purple, fontFamily: fonts.heading }]}>
                    {c.name.charAt(0).toUpperCase()}
                  </Text>
                </View>
                <View style={styles.cardHeadText}>
                  <View style={styles.titleRow}>
                    <Text style={[styles.cardTitle, { color: colors.text, fontFamily: fonts.headingSemi }]}>
                      {c.name}
                    </Text>
                    {c.joined && (
                      <View style={[styles.joinedTag, { backgroundColor: colors.chip }]}>
                        <Text style={[styles.joinedText, { color: colors.purple, fontFamily: fonts.bodySemi }]}>
                          Joined
                        </Text>
                      </View>
                    )}
                  </View>
                  <Text style={[styles.cardMeta, { color: colors.muted, fontFamily: fonts.body }]}>
                    {c.members_count} members · {c.posts_count} {c.posts_count === 1 ? 'post' : 'posts'}
                  </Text>
                </View>
                <ChevronRightIcon size={18} color={colors.muted} />
              </View>

              <Text style={[styles.cardBody, { color: colors.muted, fontFamily: fonts.body }]} numberOfLines={2}>
                {c.description}
              </Text>

              {c.current_story && (
                <View style={[styles.currentRow, { borderTopColor: colors.divider }]}>
                  <Text style={[styles.currentLabel, { color: colors.muted, fontFamily: fonts.body }]}>
                    Reading now
                  </Text>
                  <Text style={[styles.currentTitle, { color: colors.text, fontFamily: fonts.bodyMedium }]}>
                    {c.current_story.title}
                  </Text>
                </View>
              )}
            </Pressable>
          ))}

          {clubs.length === 0 && (
            <Text style={[styles.intro, { color: colors.muted, fontFamily: fonts.body }]}>
              No clubs yet.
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
  avatarTile: { width: 42, height: 42, borderRadius: 13, alignItems: 'center', justifyContent: 'center' },
  avatarLetter: { fontSize: 18 },
  cardHeadText: { flex: 1 },
  titleRow: { flexDirection: 'row', alignItems: 'center', gap: 8 },
  cardTitle: { fontSize: 15, flexShrink: 1 },
  joinedTag: { borderRadius: 999, paddingHorizontal: 8, paddingVertical: 2 },
  joinedText: { fontSize: 10 },
  cardMeta: { fontSize: 11, marginTop: 3 },
  cardBody: { fontSize: 13, lineHeight: 20 },
  currentRow: { borderTopWidth: 1, paddingTop: 10, gap: 2 },
  currentLabel: { fontSize: 10, letterSpacing: 0.6, textTransform: 'uppercase' },
  currentTitle: { fontSize: 13 },
});
