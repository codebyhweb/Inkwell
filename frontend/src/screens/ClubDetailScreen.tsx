import React, { useCallback, useState } from 'react';
import {
  ActivityIndicator,
  Pressable,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  View,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useFocusEffect } from '@react-navigation/native';
import type { NativeStackScreenProps } from '@react-navigation/native-stack';
import { useTheme } from '../theme/ThemeContext';
import { useToast } from '../toast/ToastContext';
import { ChevronLeftIcon } from '../components/Icon';
import { Avatar } from '../components/Avatar';
import {
  fetchClub,
  postClubMessage,
  toggleClubJoin,
  type Club,
} from '../services/api';
import type { RootStackParamList } from '../navigation/types';

type Props = NativeStackScreenProps<RootStackParamList, 'ClubDetail'>;

export function ClubDetailScreen({ route, navigation }: Props) {
  const { clubUuid, clubName } = route.params;
  const { colors, fonts } = useTheme();
  const { showToast } = useToast();

  const [club, setClub] = useState<Club | null>(null);
  const [loading, setLoading] = useState(true);
  const [busy, setBusy] = useState(false);
  const [draft, setDraft] = useState('');
  const [posting, setPosting] = useState(false);

  const load = useCallback(async () => {
    try {
      const res = await fetchClub(clubUuid);
      setClub(res.data.club);
    } catch {
      showToast('Could not load this club', 'error');
    } finally {
      setLoading(false);
    }
  }, [clubUuid, showToast]);

  useFocusEffect(
    useCallback(() => {
      load();
    }, [load]),
  );

  const onJoin = async () => {
    if (busy || !club) {
      return;
    }
    setBusy(true);
    try {
      const res = await toggleClubJoin(club.uuid);
      setClub(res.data.club);
      showToast(res.data.club.joined ? 'Joined the club' : 'Left the club', 'success');
    } catch {
      showToast('Could not update your membership', 'error');
    } finally {
      setBusy(false);
    }
  };

  const onPost = async () => {
    if (posting || !club) {
      return;
    }
    const body = draft.trim();
    if (body.length < 2) {
      showToast('Please write something first', 'error');
      return;
    }
    setPosting(true);
    try {
      const res = await postClubMessage(club.uuid, body);
      setClub(res.data.club);
      setDraft('');
    } catch (e) {
      showToast(e instanceof Error ? e.message : 'Could not post', 'error');
    } finally {
      setPosting(false);
    }
  };

  const posts = club?.posts ?? [];

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: colors.bg }]} edges={['top', 'bottom']}>
      <View style={styles.topBar}>
        <Pressable style={styles.topBtn} onPress={() => navigation.goBack()}>
          <ChevronLeftIcon size={24} color={colors.text} />
        </Pressable>
        <Text style={[styles.topTitle, { color: colors.text, fontFamily: fonts.bodySemi }]} numberOfLines={1}>
          {club?.name ?? clubName ?? 'Club'}
        </Text>
        <View style={styles.topBtn} />
      </View>

      {loading && !club ? (
        <View style={styles.center}>
          <ActivityIndicator size="large" color={colors.purple} />
        </View>
      ) : club ? (
        <ScrollView showsVerticalScrollIndicator={false} contentContainerStyle={styles.content}>
          <View style={styles.header}>
            <View style={[styles.bigTile, { backgroundColor: colors.chip }]}>
              <Text style={[styles.bigLetter, { color: colors.purple, fontFamily: fonts.heading }]}>
                {club.name.charAt(0).toUpperCase()}
              </Text>
            </View>
            <Text style={[styles.name, { color: colors.text, fontFamily: fonts.heading }]}>{club.name}</Text>
            <Text style={[styles.meta, { color: colors.muted, fontFamily: fonts.body }]}>
              {club.members_count} members · {club.posts_count} {club.posts_count === 1 ? 'post' : 'posts'}
              {club.category_name ? ` · ${club.category_name}` : ''}
            </Text>
          </View>

          <Text style={[styles.description, { color: colors.text, fontFamily: fonts.serif }]}>
            {club.description}
          </Text>

          {club.current_story && (
            <Pressable
              style={[styles.currentCard, { backgroundColor: colors.card, borderColor: colors.border }]}
              onPress={() =>
                navigation.navigate('StoryDetail', {
                  story: {
                    uuid: club.current_story!.uuid,
                    title: club.current_story!.title,
                    author: '',
                    genre: club.category_name ?? '',
                  } as any,
                })
              }
            >
              <View style={styles.currentText}>
                <Text style={[styles.currentLabel, { color: colors.muted, fontFamily: fonts.body }]}>
                  Reading now
                </Text>
                <Text style={[styles.currentTitle, { color: colors.text, fontFamily: fonts.bodySemi }]}>
                  {club.current_story.title}
                </Text>
              </View>
            </Pressable>
          )}

          <Pressable
            style={[
              styles.joinBtn,
              club.joined
                ? { borderColor: colors.border, backgroundColor: colors.card }
                : { borderColor: colors.purple, backgroundColor: colors.purple },
              { opacity: busy ? 0.6 : 1 },
            ]}
            onPress={onJoin}
            disabled={busy}
          >
            <Text
              style={[
                styles.joinText,
                { color: club.joined ? colors.text : colors.onPrimary, fontFamily: fonts.bodySemi },
              ]}
            >
              {club.joined ? 'Leave club' : 'Join club'}
            </Text>
          </Pressable>

          <Text style={[styles.sectionTitle, { color: colors.text, fontFamily: fonts.headingSemi }]}>
            Discussion
          </Text>

          {club.joined ? (
            <View style={styles.composer}>
              <TextInput
                style={[
                  styles.input,
                  { color: colors.text, borderColor: colors.border, backgroundColor: colors.card, fontFamily: fonts.body },
                ]}
                placeholder="Share a thought with the club…"
                placeholderTextColor={colors.muted}
                value={draft}
                onChangeText={setDraft}
                multiline
              />
              <Pressable
                style={[styles.postBtn, { backgroundColor: colors.purple, opacity: posting ? 0.6 : 1 }]}
                onPress={onPost}
                disabled={posting}
              >
                <Text style={[styles.postText, { color: colors.onPrimary, fontFamily: fonts.bodySemi }]}>
                  {posting ? '…' : 'Post'}
                </Text>
              </Pressable>
            </View>
          ) : (
            <Text style={[styles.locked, { color: colors.muted, fontFamily: fonts.body }]}>
              Join the club to join the discussion.
            </Text>
          )}

          {posts.map((p) => (
            <View key={p.uuid} style={[styles.postRow, { borderBottomColor: colors.divider }]}>
              <Avatar name={p.reader_name} avatar={p.reader_avatar} size={34} shadow={false} />
              <View style={styles.postBody}>
                <Text style={[styles.postName, { color: colors.text, fontFamily: fonts.bodySemi }]}>
                  {p.reader_name}
                </Text>
                <Text style={[styles.postText2, { color: colors.text, fontFamily: fonts.body }]}>{p.body}</Text>
                {p.likes > 0 && (
                  <Text style={[styles.postLikes, { color: colors.muted, fontFamily: fonts.body }]}>
                    {p.likes} {p.likes === 1 ? 'like' : 'likes'}
                  </Text>
                )}
              </View>
            </View>
          ))}

          {posts.length === 0 && (
            <Text style={[styles.locked, { color: colors.muted, fontFamily: fonts.body }]}>
              No posts yet.
            </Text>
          )}
        </ScrollView>
      ) : null}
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
  topTitle: { fontSize: 16, flex: 1, textAlign: 'center' },
  content: { paddingHorizontal: 20, paddingBottom: 40, gap: 14 },
  header: { alignItems: 'center', gap: 6, marginTop: 8 },
  bigTile: { width: 72, height: 72, borderRadius: 22, alignItems: 'center', justifyContent: 'center' },
  bigLetter: { fontSize: 30 },
  name: { fontSize: 22, textAlign: 'center', marginTop: 4 },
  meta: { fontSize: 12, textAlign: 'center' },
  description: { fontSize: 14, lineHeight: 23, textAlign: 'center' },
  currentCard: { borderWidth: 1, borderRadius: 14, padding: 14 },
  currentText: { gap: 2 },
  currentLabel: { fontSize: 10, letterSpacing: 0.6, textTransform: 'uppercase' },
  currentTitle: { fontSize: 14 },
  joinBtn: { borderWidth: 1, borderRadius: 14, paddingVertical: 13, alignItems: 'center' },
  joinText: { fontSize: 14 },
  sectionTitle: { fontSize: 15, marginTop: 8 },
  composer: { flexDirection: 'row', alignItems: 'flex-end', gap: 10 },
  input: {
    flex: 1,
    borderWidth: 1,
    borderRadius: 14,
    paddingHorizontal: 14,
    paddingVertical: 10,
    minHeight: 46,
    maxHeight: 120,
    fontSize: 14,
    textAlignVertical: 'top',
  },
  postBtn: {
    height: 46,
    paddingHorizontal: 18,
    borderRadius: 14,
    alignItems: 'center',
    justifyContent: 'center',
  },
  postText: { fontSize: 14 },
  locked: { fontSize: 13, lineHeight: 20 },
  postRow: { flexDirection: 'row', gap: 12, paddingVertical: 14, borderBottomWidth: 1 },
  postBody: { flex: 1 },
  postName: { fontSize: 13, marginBottom: 3 },
  postText2: { fontSize: 14, lineHeight: 21 },
  postLikes: { fontSize: 11, marginTop: 5 },
});
