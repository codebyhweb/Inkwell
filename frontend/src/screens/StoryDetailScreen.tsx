import React, { useCallback, useEffect, useState } from 'react';
import {
  ActivityIndicator,
  Alert,
  Image,
  KeyboardAvoidingView,
  Modal,
  Platform,
  Pressable,
  ScrollView,
  Share,
  StyleSheet,
  Text,
  TextInput,
  View,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { LinearGradient } from 'expo-linear-gradient';
import type { NativeStackScreenProps } from '@react-navigation/native-stack';
import { useTheme } from '../theme/ThemeContext';
import { useToast } from '../toast/ToastContext';
import { BookmarkIcon, ChevronLeftIcon, ChevronRightIcon, HeartIcon, StarIcon } from '../components/Icon';
import { fetchStoryDetail, postComment, reportStory, submitReview, toggleBookmark, toggleChapterBookmark, toggleFavorite, toggleFollowWriter, fetchCommentThreads, replyToComment, reactToComment, deleteComment, fetchRatingEligibility } from '../services/api';
import { coverGradients, type CoverVariant } from '../theme/tokens';
import { formatCount } from '../utils/format';
import type { Comment, CommentThread, Review, Story, StoryDetailResult } from '../services/api';import { Avatar } from '../components/Avatar';
import type { RootStackParamList } from '../navigation/types';

type Props = NativeStackScreenProps<RootStackParamList, 'StoryDetail'>;

/** "52 min" / "8h" → "6h" style shown in the design. */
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

/** Plain gradient / image cover (no title overlay), matching the design. */
function ageLabel(rating?: string | null): string {
  switch (rating) {
    case 'mature':
      return 'Mature';
    case 'teen':
      return 'Teen';
    default:
      return 'All ages';
  }
}

function formatDate(value?: string | null): string {
  if (!value) {
    return '—';
  }
  const date = new Date(value.replace(' ', 'T'));
  if (Number.isNaN(date.getTime())) {
    return '—';
  }
  return date.toLocaleDateString(undefined, { year: 'numeric', month: 'short', day: 'numeric' });
}

const LANGUAGES: Record<number, string> = {
  1: 'English',
  2: 'Spanish',
  3: 'French',
  4: 'Yoruba',
  5: 'Hausa',
  6: 'Igbo',
};

function languageLabel(id?: number | null): string {
  if (!id) {
    return 'English';
  }
  return LANGUAGES[id] ?? 'English';
}

function DetailRow({ label, value }: { label: string; value: string }) {
  const { colors, fonts } = useTheme();
  return (
    <View style={[styles.detailRow, { borderBottomColor: colors.divider }]}>
      <Text style={[styles.detailLabel, { color: colors.muted, fontFamily: fonts.body }]}>{label}</Text>
      <Text style={[styles.detailValue, { color: colors.text, fontFamily: fonts.bodyMedium }]}>{value}</Text>
    </View>
  );
}function PlainCover({
  story,
  width,
  height,
  rounded,
}: {
  story: Story;
  width: number;
  height: number;
  rounded: number;
}) {
  const hasImage = typeof story.cover === 'string' && !(story.cover in coverGradients);
  return (
    <View
      style={{
        width,
        height,
        borderRadius: rounded,
        shadowColor: '#6F4E37',
        shadowOpacity: 0.4,
        shadowRadius: 44,
        shadowOffset: { width: 0, height: 20 },
        elevation: 12,
      }}
    >
      {hasImage ? (
        <Image source={{ uri: story.cover }} style={{ width, height, borderRadius: rounded }} resizeMode="cover" />
      ) : (
        <LinearGradient
          colors={coverGradients[(story.cover ?? 'purple') as CoverVariant] ?? coverGradients.purple}
          style={{ width, height, borderRadius: rounded }}
        />
      )}
    </View>
  );
}

export function StoryDetailScreen({ route, navigation }: Props) {
  const { story: initialStory } = route.params;
  const { colors, fonts } = useTheme();
  const { showToast } = useToast();

  const [detail, setDetail] = useState<StoryDetailResult | null>(null);
  const [loading, setLoading] = useState(true);
  const [bookmarked, setBookmarked] = useState(false);
  const [toggling, setToggling] = useState(false);
  const [reviews, setReviews] = useState<Review[]>([]);
  const [myReview, setMyReview] = useState<Review | null>(null);
  const [reviewRating, setReviewRating] = useState(5);
  const [reviewText, setReviewText] = useState('');
  const [submitting, setSubmitting] = useState(false);
  const [reviewOpen, setReviewOpen] = useState(false);
  const [comments, setComments] = useState<Comment[]>([]);
  const [commentText, setCommentText] = useState('');
  const [postingComment, setPostingComment] = useState(false);
  const [threads, setThreads] = useState<CommentThread[]>([]);
  const [replyTo, setReplyTo] = useState<CommentThread | null>(null);
  const [replyText, setReplyText] = useState('');
  const [sendingReply, setSendingReply] = useState(false);
  const [following, setFollowing] = useState(false);
  const [followBusy, setFollowBusy] = useState(false);
  const [reportOpen, setReportOpen] = useState(false);
  const [favorite, setFavorite] = useState(false);
  const [bookmarkedChapters, setBookmarkedChapters] = useState<Record<number, boolean>>({});

  const load = useCallback(async () => {
    setLoading(true);
    try {
      const res = await fetchStoryDetail(initialStory.uuid);
      setDetail(res.data);
      setBookmarked(res.data.bookmarked);
      setFollowing(res.data.following ?? false);
      setReviews(res.data.reviews);
      setMyReview(res.data.my_review);
      setComments(res.data.comments ?? []);
      if (res.data.my_review) {
        setReviewRating(res.data.my_review.rating);
        setReviewText(res.data.my_review.body);
      }
      try {
        const t = await fetchCommentThreads(initialStory.uuid);
        setThreads(t.data.comments ?? []);
      } catch {
        setThreads([]);
      }
    } catch {
      showToast('Could not load this story', 'error');
    } finally {
      setLoading(false);
    }
  }, [initialStory.uuid, showToast]);

  useEffect(() => {
    load();
  }, [load]);

  const story = detail?.story ?? initialStory;
  const chapters = detail?.chapters ?? [];

  const onBookmark = async () => {
    if (toggling) {
      return;
    }
    setToggling(true);
    try {
      const res = await toggleBookmark(story.uuid);
      setBookmarked(res.data.bookmarked);
      showToast(
        res.data.bookmarked ? 'Added to your library' : 'Removed from your library',
        res.data.bookmarked ? 'success' : 'info',
      );
    } catch {
      showToast('Could not update your library', 'error');
    } finally {
      setToggling(false);
    }
  };

  const read = (chapterNumber = 1) => navigation.navigate('Reader', { story, initialChapter: chapterNumber });

  const onFollow = async () => {
    if (followBusy || !story.writer_uuid) {
      return;
    }
    setFollowBusy(true);
    try {
      const res = await toggleFollowWriter(story.writer_uuid);
      setFollowing(res.data.following);
      showToast(res.data.following ? `Following ${story.author}` : `Unfollowed ${story.author}`, 'success');
    } catch {
      showToast('Could not update follow state', 'error');
    } finally {
      setFollowBusy(false);
    }
  };

  const onShare = async () => {    try {
      await Share.share({
        message: `Reading "${story.title}" by ${story.author} on Readora.`,
        title: story.title,
      });
    } catch {
      showToast('Could not open the share sheet', 'error');
    }
  };

  const onFavorite = async () => {
    try {
      const res = await toggleFavorite(story.uuid);
      setFavorite(res.data.favorite);
      showToast(res.data.favorite ? 'Added to favorites' : 'Removed from favorites', 'success');
    } catch {
      showToast('Could not update favorites', 'error');
    }
  };

  const onBookmarkChapter = async (chapterNumber: number) => {
    try {
      const res = await toggleChapterBookmark(story.uuid, chapterNumber);
      setBookmarkedChapters((prev) => ({ ...prev, [chapterNumber]: res.data.bookmarked }));
      showToast(res.data.bookmarked ? 'Chapter bookmarked' : 'Bookmark removed', 'success');
    } catch {
      showToast('Could not bookmark that chapter', 'error');
    }
  };

  const onReport = (reason: 'copyright' | 'explicit_content' | 'harassment' | 'spam' | 'misinformation' | 'other') => {    setReportOpen(false);
    reportStory(story.uuid, reason, '')
      .then(() => showToast('Report submitted — thank you', 'success'))
      .catch((e: unknown) =>
        showToast(e instanceof Error ? e.message : 'Could not submit the report', 'error'),
      );
  };
  const onReviewSubmit = async () => {
    if (submitting) {
      return;
    }
    if (reviewText.trim().length < 3) {
      showToast('Please write a short review', 'error');
      return;
    }
    setSubmitting(true);
    try {
      const res = await submitReview(story.uuid, { rating: reviewRating, body: reviewText.trim() });
      setReviews(res.data.reviews);
      setMyReview(res.data.my_review);
      setDetail((d) => (d ? { ...d, story: res.data.story, reviews: res.data.reviews, my_review: res.data.my_review } : d));
      setReviewOpen(false);
      showToast('Thanks for your review!', 'success');
    } catch (e) {
      showToast(e instanceof Error ? e.message : 'Could not post your review', 'error');
    } finally {
      setSubmitting(false);
    }
  };

  const openReview = async () => {
    try {
      const res = await fetchRatingEligibility(story.uuid);
      if (!res.data.can_rate && !res.data.my_review) {
        showToast(res.data.reason ?? 'You are not eligible to rate this story yet', 'error');
        return;
      }
    } catch {
      // Fall through: the server enforces eligibility on submit anyway.
    }
    setReviewOpen(true);
  };
  const closeReview = () => setReviewOpen(false);

  const onCommentSubmit = async () => {
    if (postingComment) {
      return;
    }
    const body = commentText.trim();
    if (body.length < 2) {
      showToast('Please write a comment', 'error');
      return;
    }
    setPostingComment(true);
    try {
      const res = await postComment(story.uuid, body);
      setComments(res.data.comments);
      setCommentText('');
      showToast('Comment posted', 'success');
      const t = await fetchCommentThreads(story.uuid);
      setThreads(t.data.comments ?? []);
    } catch (e) {
      showToast(e instanceof Error ? e.message : 'Could not post your comment', 'error');
    } finally {
      setPostingComment(false);
    }
  };

  const openReply = (thread: CommentThread) => {
    setReplyTo(thread);
    setReplyText('');
  };

  const onReplySubmit = async () => {
    if (!replyTo || sendingReply) {
      return;
    }
    const body = replyText.trim();
    if (body.length < 2) {
      showToast('Please write a reply', 'error');
      return;
    }
    setSendingReply(true);
    try {
      const res = await replyToComment(story.uuid, replyTo.uuid, body);
      setThreads(res.data.comments);
      setReplyTo(null);
      setReplyText('');
      showToast('Reply posted', 'success');
    } catch (e) {
      showToast(e instanceof Error ? e.message : 'Could not post your reply', 'error');
    } finally {
      setSendingReply(false);
    }
  };

  const onReact = async (thread: CommentThread) => {
    try {
      await reactToComment(story.uuid, thread.uuid, 'love');
      const t = await fetchCommentThreads(story.uuid);
      setThreads(t.data.comments ?? []);
    } catch {
      showToast('Could not save your reaction', 'error');
    }
  };

  const onDeleteOwn = (thread: CommentThread) => {
    Alert.alert('Delete comment?', 'This cannot be undone.', [
      { text: 'Cancel', style: 'cancel' },
      {
        text: 'Delete',
        style: 'destructive',
        onPress: async () => {
          try {
            const res = await deleteComment(story.uuid, thread.uuid, 'comment');
            setThreads(res.data.comments);
            showToast('Comment deleted', 'success');
          } catch {
            showToast('Could not delete that comment', 'error');
          }
        },
      },
    ]);
  };

  if (loading && !detail) {
    return (
      <SafeAreaView style={[styles.center, { backgroundColor: colors.bg }]}>
        <ActivityIndicator size="large" color={colors.purple} />
      </SafeAreaView>
    );
  }

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: colors.bg }]} edges={['top', 'bottom']}>
      <ScrollView showsVerticalScrollIndicator={false} contentContainerStyle={styles.content}>
        {/* Hero header */}
        <LinearGradient colors={['rgba(111,78,55,0.08)', 'transparent']} style={styles.hero}>
          <View style={styles.heroTop}>
            <Pressable style={[styles.roundBtn, { backgroundColor: colors.card }]} onPress={() => navigation.goBack()}>
              <ChevronLeftIcon size={20} color={colors.text} />
            </Pressable>
            <Pressable style={[styles.roundBtn, { backgroundColor: colors.card }]} onPress={onBookmark}>
              <HeartIcon size={20} color={bookmarked ? '#FF6B6B' : colors.muted} filled={bookmarked} />
            </Pressable>
          </View>
          <View style={styles.heroBody}>
            <PlainCover story={story} width={150} height={214} rounded={18} />
            <Text style={[styles.genreLabel, { color: colors.purple, fontFamily: fonts.bodySemi }]}>
              {(story.genre || '').toUpperCase()} · {(story.completion_status || '').toUpperCase()}
            </Text>
            <Text style={[styles.title, { color: colors.text, fontFamily: fonts.heading }]}>{story.title}</Text>
            <Pressable
              onPress={() =>
                navigation.navigate('WriterProfile', { writerUuid: story.writer_uuid, penName: story.author })
              }
              hitSlop={6}
            >
              <Text style={[styles.author, { color: colors.purple, fontFamily: fonts.body }]}>
                by {story.author}
              </Text>
            </Pressable>
          </View>
        </LinearGradient>

        {/* Stats row */}
        <View style={styles.statsRow}>
          <StatBlock value={String(story.rating)} label="Rating" />
          <View style={[styles.statDivider, { backgroundColor: colors.divider }]} />
          <StatBlock value={formatCount(story.views)} label="Reads" />
          <View style={[styles.statDivider, { backgroundColor: colors.divider }]} />
          <StatBlock value={hoursLabel(story.reading_time)} label="Read time" />
          <View style={[styles.statDivider, { backgroundColor: colors.divider }]} />
          <StatBlock value={String(story.chapter_count)} label="Chapters" />
        </View>

        {/* Status + age rating + language */}
        <View style={styles.badgeRow}>
          {story.completion_status === 'completed' ? (
            <View style={[styles.statusBadge, { backgroundColor: 'rgba(34,197,94,0.14)' }]}>
              <Text style={[styles.statusText, { color: '#1F7A44', fontFamily: fonts.bodySemi }]}>Completed</Text>
            </View>
          ) : (
            <View style={[styles.statusBadge, { backgroundColor: colors.chip }]}>
              <Text style={[styles.statusText, { color: colors.purple, fontFamily: fonts.bodySemi }]}>Ongoing</Text>
            </View>
          )}
          <View style={[styles.statusBadge, { backgroundColor: colors.chip }]}>
            <Text style={[styles.statusText, { color: colors.muted, fontFamily: fonts.bodySemi }]}>
              {ageLabel(story.age_rating)} rating
            </Text>
          </View>
          <View style={[styles.statusBadge, { backgroundColor: colors.chip }]}>
            <Text style={[styles.statusText, { color: colors.muted, fontFamily: fonts.bodySemi }]}>
              {story.is_premium ? 'Premium' : 'Free'}
            </Text>
          </View>
        </View>

        {/* Publication details */}
        <View style={styles.detailList}>
          <DetailRow label="Status" value={story.completion_status === 'completed' ? 'Completed' : 'Ongoing'} />
          <DetailRow label="Content rating" value={ageLabel(story.age_rating)} />
          <DetailRow label="Language" value={languageLabel(detail?.story?.language_id)} />
          <DetailRow label="Chapters" value={String(story.chapter_count)} />
          <DetailRow label="Reads" value={formatCount(story.views)} />
          <DetailRow label="Published" value={formatDate(story.published_at)} />
          <DetailRow label="Last updated" value={formatDate((story as { updated_at?: string }).updated_at)} />
        </View>

        {/* Action bar */}
        <View style={styles.actionBar}>
          <Pressable
            style={[styles.actionPill, { borderColor: colors.border, backgroundColor: bookmarked ? colors.chip : colors.card }]}
            onPress={onBookmark}
          >
            <HeartIcon size={16} color={bookmarked ? '#FF6B6B' : colors.muted} filled={bookmarked} />
            <Text style={[styles.actionPillText, { color: colors.text, fontFamily: fonts.bodyMedium }]}>
              {bookmarked ? 'Saved' : 'Add to Library'}
            </Text>
          </Pressable>
          <Pressable
            style={[styles.actionPill, { borderColor: colors.border, backgroundColor: following ? colors.chip : colors.card }]}
            onPress={onFollow}
            disabled={followBusy}
          >
            <Text style={[styles.actionPillText, { color: colors.text, fontFamily: fonts.bodyMedium }]}>
              {following ? 'Following' : 'Follow author'}
            </Text>
          </Pressable>
          <Pressable
            style={[styles.actionPill, { borderColor: colors.border, backgroundColor: favorite ? colors.chip : colors.card }]}
            onPress={onFavorite}
          >
            <HeartIcon size={16} color={favorite ? '#E0245E' : colors.muted} filled={favorite} />
            <Text style={[styles.actionPillText, { color: colors.text, fontFamily: fonts.bodyMedium }]}>
              {favorite ? 'Favorite' : 'Favourite'}
            </Text>
          </Pressable>
          <Pressable style={[styles.actionPill, { borderColor: colors.border, backgroundColor: colors.card }]} onPress={onShare}>
            <Text style={[styles.actionPillText, { color: colors.text, fontFamily: fonts.bodyMedium }]}>Share</Text>
          </Pressable>
          <Pressable style={[styles.actionPill, { borderColor: colors.border, backgroundColor: colors.card }]} onPress={() => setReportOpen(true)}>
            <Text style={[styles.actionPillText, { color: '#B3261E', fontFamily: fonts.bodyMedium }]}>Report</Text>
          </Pressable>
        </View>

        {/* Blurb */}
        {!!story.subtitle && (
          <View style={styles.blurbWrap}>
            <Text style={[styles.blurb, { color: colors.text, fontFamily: fonts.serif }]}>{story.subtitle}</Text>
          </View>
        )}

        {/* Genres & tags */}
        {((detail?.genres?.length ?? 0) > 0 || (detail?.tags?.length ?? 0) > 0) && (
          <View style={styles.metaWrap}>
            {(detail?.genres ?? []).map((g) => (
              <View key={g.uuid} style={[styles.genrePill, { backgroundColor: colors.chip }]}>
                <Text style={[styles.genrePillText, { color: colors.purple, fontFamily: fonts.bodyMedium }]}>
                  {g.name}
                </Text>
              </View>
            ))}
            {(detail?.tags ?? []).map((t) => (
              <View key={t.uuid} style={[styles.tagPill, { borderColor: colors.border }]}>
                <Text style={[styles.tagPillText, { color: colors.muted, fontFamily: fonts.body }]}>{t.name}</Text>
              </View>
            ))}
          </View>
        )}

        {/* Chapters */}
        <View style={styles.chaptersWrap}>
          <View style={styles.chaptersHead}>
            <Text style={[styles.chaptersTitle, { color: colors.text, fontFamily: fonts.headingSemi }]}>Chapters</Text>
            <Text style={[styles.chaptersCount, { color: colors.muted, fontFamily: fonts.body }]}>
              {chapters.length} total
            </Text>
          </View>
          {chapters.map((c) => (
            <Pressable
              key={c.uuid}
              style={[styles.chapterRow, { borderBottomColor: colors.divider }]}
              onPress={() => read(c.chapter_number)}
            >
              <Text style={[styles.chapterNum, { color: colors.purple, fontFamily: fonts.headingSemi }]}>
                {String(c.chapter_number).padStart(2, '0')}
              </Text>
              <View style={styles.chapterInfo}>
                <Text style={[styles.chapterTitle, { color: colors.text, fontFamily: fonts.bodySemi }]}>{c.title}</Text>
                <Text style={[styles.chapterTime, { color: colors.muted, fontFamily: fonts.body }]}>{c.reading_time}</Text>
              </View>
              <Pressable hitSlop={10} onPress={() => onBookmarkChapter(c.chapter_number)} style={styles.chapterBookmark}>
                <BookmarkIcon
                  size={18}
                  color={bookmarkedChapters[c.chapter_number] ? colors.purple : colors.muted}
                  filled={!!bookmarkedChapters[c.chapter_number]}
                />
              </Pressable>
              <ChevronRightIcon size={18} color={colors.muted} />
            </Pressable>
          ))}
          {chapters.length === 0 && (
            <Text style={[styles.chapterTime, { color: colors.muted, fontFamily: fonts.body }]}>No chapters yet.</Text>
          )}
        </View>

        {/* Reviews */}
        <View style={styles.reviewsWrap}>
          <View style={styles.reviewsHead}>
            <View style={styles.reviewsHeadLeft}>
              <Text style={[styles.chaptersTitle, { color: colors.text, fontFamily: fonts.headingSemi }]}>Reviews</Text>
              <Text style={[styles.reviewsCount, { color: colors.muted, fontFamily: fonts.body }]}>
                {reviews.length > 0 ? `${reviews.length} review${reviews.length === 1 ? '' : 's'}` : 'No reviews yet'}
              </Text>
            </View>
            <Pressable
              style={[styles.writeBtn, { borderColor: colors.border, backgroundColor: colors.card }]}
              onPress={openReview}
              hitSlop={6}
            >
              <Text style={[styles.writeBtnText, { color: colors.purple, fontFamily: fonts.bodyMedium }]}>
                {myReview ? 'Edit review' : 'Write review'}
              </Text>
            </Pressable>
          </View>
        </View>

        {/* Discussions */}
        <View style={styles.discussionWrap}>
          <View style={styles.chaptersHead}>
            <Text style={[styles.chaptersTitle, { color: colors.text, fontFamily: fonts.headingSemi }]}>Discussions</Text>
            <Text style={[styles.chaptersCount, { color: colors.muted, fontFamily: fonts.body }]}>
              {threads.length > 0 ? `${threads.length} comment${threads.length === 1 ? '' : 's'}` : 'Be the first'}
            </Text>
          </View>

          <View style={styles.commentComposer}>
            <TextInput
              style={[
                styles.commentInput,
                { color: colors.text, borderColor: colors.border, backgroundColor: colors.card, fontFamily: fonts.body },
              ]}
              placeholder="Share your thoughts…"
              placeholderTextColor={colors.muted}
              value={commentText}
              onChangeText={setCommentText}
              multiline
            />
            <Pressable
              style={[styles.commentSend, { backgroundColor: colors.purple, opacity: postingComment ? 0.6 : 1 }]}
              onPress={onCommentSubmit}
              disabled={postingComment}
            >
              <Text style={[styles.commentSendText, { color: colors.onPrimary, fontFamily: fonts.bodySemi }]}>
                {postingComment ? '…' : 'Post'}
              </Text>
            </Pressable>
          </View>

          {threads.map((c) => (
            <View key={c.uuid} style={[styles.commentRow, { borderBottomColor: colors.divider }]}>
              <Avatar name={c.reader_name} avatar={c.reader_avatar} size={34} shadow={false} />
              <View style={styles.commentBody}>
                <Text style={[styles.commentName, { color: colors.text, fontFamily: fonts.bodySemi }]}>
                  {c.reader_name}
                </Text>
                <Text style={[styles.commentText, { color: colors.text, fontFamily: fonts.body }]}>{c.body}</Text>

                <View style={styles.commentActions}>
                  <Pressable onPress={() => onReact(c)} hitSlop={8}>
                    <Text
                      style={[
                        styles.commentAction,
                        { color: c.my_reaction ? '#E0245E' : colors.muted, fontFamily: fonts.bodyMedium },
                      ]}
                    >
                      {c.my_reaction ? '♥ Loved' : '♡ Love'}
                    </Text>
                  </Pressable>
                  <Pressable onPress={() => openReply(c)} hitSlop={8}>
                    <Text style={[styles.commentAction, { color: colors.muted, fontFamily: fonts.bodyMedium }]}>Reply</Text>
                  </Pressable>
                  {c.mine && (
                    <Pressable onPress={() => onDeleteOwn(c)} hitSlop={8}>
                      <Text style={[styles.commentAction, { color: '#B3261E', fontFamily: fonts.bodyMedium }]}>Delete</Text>
                    </Pressable>
                  )}
                </View>

                {c.replies.length > 0 && (
                  <View style={[styles.replyList, { borderLeftColor: colors.divider }]}>
                    {c.replies.map((r) => (
                      <View key={r.uuid} style={styles.replyRow}>
                        <Avatar name={r.reader_name} avatar={r.reader_avatar} size={22} shadow={false} />
                        <View style={styles.flex}>
                          <Text style={[styles.replyName, { color: colors.text, fontFamily: fonts.bodySemi }]}>
                            {r.reader_name}
                          </Text>
                          <Text style={[styles.replyText, { color: colors.text, fontFamily: fonts.body }]}>{r.body}</Text>
                        </View>
                      </View>
                    ))}
                  </View>
                )}

                {replyTo?.uuid === c.uuid && (
                  <View style={styles.replyComposer}>
                    <TextInput
                      style={[
                        styles.commentInput,
                        { color: colors.text, borderColor: colors.border, backgroundColor: colors.bg, fontFamily: fonts.body },
                      ]}
                      placeholder={`Reply to ${c.reader_name}…`}
                      placeholderTextColor={colors.muted}
                      value={replyText}
                      onChangeText={setReplyText}
                      multiline
                      autoFocus
                    />
                    <Pressable
                      style={[styles.commentSend, { backgroundColor: colors.purple, opacity: sendingReply ? 0.6 : 1 }]}
                      onPress={onReplySubmit}
                      disabled={sendingReply}
                    >
                      <Text style={[styles.commentSendText, { color: colors.onPrimary, fontFamily: fonts.bodySemi }]}>
                        {sendingReply ? '…' : 'Send'}
                      </Text>
                    </Pressable>
                  </View>
                )}
              </View>
            </View>
          ))}
          {threads.length === 0 && (
            <Text style={[styles.chapterTime, { color: colors.muted, fontFamily: fonts.body }]}>
              No comments yet — start the conversation.
            </Text>
          )}
        </View>

        {/* Related stories */}
        {(detail?.related?.length ?? 0) > 0 && (
          <View style={styles.relatedWrap}>
            <Text style={[styles.chaptersTitle, { color: colors.text, fontFamily: fonts.headingSemi }]}>
              Related stories
            </Text>
            <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.relatedRail}>
              {(detail?.related ?? []).map((r) => (
                <Pressable
                  key={r.uuid}
                  style={styles.relatedCard}
                  onPress={() => navigation.push('StoryDetail', { story: r })}
                >
                  <PlainCover story={r} width={96} height={138} rounded={12} />
                  <Text
                    style={[styles.relatedTitle, { color: colors.text, fontFamily: fonts.bodySemi }]}
                    numberOfLines={2}
                  >
                    {r.title}
                  </Text>
                  <Text style={[styles.relatedAuthor, { color: colors.muted, fontFamily: fonts.body }]} numberOfLines={1}>
                    {r.author}
                  </Text>
                </Pressable>
              ))}
            </ScrollView>
          </View>
        )}
      </ScrollView>

      {/* Bottom CTA */}
      <View style={styles.ctaWrap}>
        <Pressable style={[styles.cta, { backgroundColor: colors.purple }]} onPress={() => read()}>
          <Text style={[styles.ctaText, { color: colors.onPrimary, fontFamily: fonts.headingSemi }]}>
            Start reading
          </Text>
        </Pressable>
      </View>

      {/* Report modal */}
      <Modal visible={reportOpen} transparent animationType="fade" onRequestClose={() => setReportOpen(false)}>
        <Pressable style={styles.modalBackdrop} onPress={() => setReportOpen(false)} />
        <View style={[styles.reportCard, { backgroundColor: colors.bg, borderColor: colors.border }]}>
          <Text style={[styles.modalTitle, { color: colors.text, fontFamily: fonts.headingSemi }]}>
            Report this story
          </Text>
          <Text style={[styles.reportHint, { color: colors.muted, fontFamily: fonts.body }]}>
            Our moderation team reviews every report.
          </Text>
          {(
            [
              ['copyright', 'Copyright violation'],
              ['explicit_content', 'Explicit content'],
              ['harassment', 'Harassment'],
              ['spam', 'Spam'],
              ['misinformation', 'Misleading content'],
              ['other', 'Something else'],
            ] as const
          ).map(([value, label]) => (
            <Pressable
              key={value}
              style={[styles.reportRow, { borderColor: colors.border }]}
              onPress={() => onReport(value)}
            >
              <Text style={[styles.reportRowText, { color: colors.text, fontFamily: fonts.bodyMedium }]}>
                {label}
              </Text>
            </Pressable>
          ))}
        </View>
      </Modal>

      {/* Review modal */}
      <Modal visible={reviewOpen} transparent animationType="slide" onRequestClose={closeReview}>
        <KeyboardAvoidingView
          behavior={Platform.OS === 'ios' ? 'padding' : undefined}
          style={styles.modalRoot}
        >
          <Pressable style={styles.modalBackdrop} onPress={closeReview} />
          <View style={[styles.modalSheet, { backgroundColor: colors.bg, borderColor: colors.border }]}>
            <View style={[styles.modalGrabber, { backgroundColor: colors.border }]} />
            <Text style={[styles.modalTitle, { color: colors.text, fontFamily: fonts.headingSemi }]}>
              {myReview ? 'Edit your review' : 'Rate this story'}
            </Text>
            <View style={styles.modalStars}>
              {[1, 2, 3, 4, 5].map((n) => (
                <Pressable key={n} onPress={() => setReviewRating(n)} hitSlop={6}>
                  <StarIcon size={38} color={colors.gold} filled={n <= reviewRating} />
                </Pressable>
              ))}
            </View>
            <TextInput
              style={[
                styles.modalInput,
                { color: colors.text, borderColor: colors.border, backgroundColor: colors.card, fontFamily: fonts.body },
              ]}
              placeholder={myReview ? 'Edit your review…' : 'What did you think?'}
              placeholderTextColor={colors.muted}
              value={reviewText}
              onChangeText={setReviewText}
              multiline
            />
            <View style={styles.modalActions}>
              <Pressable
                style={[styles.modalCancel, { borderColor: colors.border, backgroundColor: colors.card }]}
                onPress={closeReview}
                disabled={submitting}
              >
                <Text style={[styles.modalCancelText, { color: colors.text, fontFamily: fonts.bodyMedium }]}>
                  Cancel
                </Text>
              </Pressable>
              <Pressable
                style={[styles.modalSubmit, { backgroundColor: colors.purple, opacity: submitting ? 0.6 : 1 }]}
                onPress={onReviewSubmit}
                disabled={submitting}
              >
                <Text style={[styles.modalSubmitText, { color: colors.onPrimary, fontFamily: fonts.bodySemi }]}>
                  {submitting ? 'Posting…' : myReview ? 'Update review' : 'Post review'}
                </Text>
              </Pressable>
            </View>
          </View>
        </KeyboardAvoidingView>
      </Modal>
    </SafeAreaView>
  );
}

function StatBlock({ value, label }: { value: string; label: string }) {
  const { colors, fonts } = useTheme();
  return (
    <View style={styles.statBlock}>
      <Text style={[styles.statValue, { color: colors.text, fontFamily: fonts.heading }]}>{value}</Text>
      <Text style={[styles.statLabel, { color: colors.muted, fontFamily: fonts.body }]}>{label}</Text>
    </View>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1 },
  center: { flex: 1, alignItems: 'center', justifyContent: 'center' },
  content: { paddingBottom: 96 },
  hero: { padding: 6, paddingBottom: 24 },
  heroTop: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: 16,
    marginBottom: 20,
  },
  roundBtn: {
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
  heroBody: { alignItems: 'center', textAlign: 'center' },
  genreLabel: { fontSize: 11, letterSpacing: 1, marginTop: 18 },
  title: { fontSize: 26, letterSpacing: -0.3, marginTop: 6, marginBottom: 4, textAlign: 'center', paddingHorizontal: 24 },
  author: { fontSize: 14 },
  statsRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-around',
    paddingHorizontal: 22,
    paddingBottom: 20,
  },
  statBlock: { alignItems: 'center' },
  statValue: { fontSize: 18 },
  statLabel: { fontSize: 11, marginTop: 2 },
  statDivider: { width: 1, height: 30 },
  blurbWrap: { paddingHorizontal: 22, paddingBottom: 20 },
  badgeRow: { flexDirection: 'row', flexWrap: 'wrap', gap: 7, paddingHorizontal: 22, paddingBottom: 16 },
  statusBadge: { borderRadius: 999, paddingHorizontal: 11, paddingVertical: 5 },
  statusText: { fontSize: 11 },
  detailList: { paddingHorizontal: 22, paddingBottom: 18 },
  detailRow: { flexDirection: 'row', justifyContent: 'space-between', paddingVertical: 9, borderBottomWidth: 1 },
  detailLabel: { fontSize: 12.5 },
  detailValue: { fontSize: 12.5 },
  actionBar: { flexDirection: 'row', flexWrap: 'wrap', gap: 8, paddingHorizontal: 22, paddingBottom: 20 },
  actionPill: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    borderWidth: 1,
    borderRadius: 999,
    paddingHorizontal: 13,
    paddingVertical: 8,
  },
  actionPillText: { fontSize: 12 },
  relatedWrap: { paddingTop: 22, paddingBottom: 10 },
  relatedRail: { paddingHorizontal: 22, gap: 14, paddingTop: 12 },
  relatedCard: { width: 96 },
  relatedTitle: { fontSize: 12.5, marginTop: 7, lineHeight: 17 },
  relatedAuthor: { fontSize: 10.5, marginTop: 2 },
  reportCard: {
    position: 'absolute',
    left: 20,
    right: 20,
    top: '24%',
    borderRadius: 18,
    borderWidth: 1,
    padding: 20,
    gap: 8,
  },
  reportHint: { fontSize: 12, marginBottom: 4 },
  reportRow: { borderWidth: 1, borderRadius: 10, paddingVertical: 11, paddingHorizontal: 14 },
  reportRowText: { fontSize: 13 },
  metaWrap: { flexDirection: 'row', flexWrap: 'wrap', gap: 7, paddingHorizontal: 22, paddingBottom: 20 },
  genrePill: { borderRadius: 999, paddingHorizontal: 12, paddingVertical: 5 },
  genrePillText: { fontSize: 11.5 },
  tagPill: { borderRadius: 8, borderWidth: 1, paddingHorizontal: 10, paddingVertical: 5 },
  tagPillText: { fontSize: 11 },  blurb: { fontSize: 15, lineHeight: 26 },
  chaptersWrap: { paddingHorizontal: 22, paddingBottom: 10 },
  chaptersHead: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    marginBottom: 6,
  },
  chaptersTitle: { fontSize: 16 },
  chaptersCount: { fontSize: 12 },
  chapterBookmark: { paddingHorizontal: 8 },
  chapterRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 14,
    paddingVertical: 14,
    borderBottomWidth: 1,
  },
  chapterNum: { fontSize: 14, width: 26 },
  chapterInfo: { flex: 1 },
  chapterTitle: { fontSize: 14 },
  chapterTime: { fontSize: 11, marginTop: 2 },
  reviewsWrap: { paddingHorizontal: 22, paddingTop: 20 },
  reviewsHead: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
  },
  reviewsHeadLeft: { flexDirection: 'row', alignItems: 'baseline', gap: 8 },
  reviewsCount: { fontSize: 12 },
  writeBtn: {
    borderRadius: 999,
    borderWidth: 1,
    paddingHorizontal: 16,
    paddingVertical: 7,
  },
  writeBtnText: { fontSize: 13 },
  discussionWrap: { paddingHorizontal: 22, paddingTop: 24 },
  commentComposer: { flexDirection: 'row', alignItems: 'flex-end', gap: 10, marginTop: 10, marginBottom: 6 },
  commentInput: {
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
  commentSend: {
    height: 46,
    paddingHorizontal: 18,
    borderRadius: 14,
    alignItems: 'center',
    justifyContent: 'center',
  },
  commentSendText: { fontSize: 14 },
  commentRow: {
    flexDirection: 'row',
    gap: 12,
    paddingVertical: 14,
    borderBottomWidth: 1,
  },
  commentBody: { flex: 1 },
  commentName: { fontSize: 13, marginBottom: 3 },
  commentText: { fontSize: 14, lineHeight: 21 },
  commentLikes: { fontSize: 11, marginTop: 5 },
  commentActions: { flexDirection: 'row', gap: 16, marginTop: 7 },
  commentAction: { fontSize: 11.5 },
  replyList: { marginTop: 9, paddingLeft: 12, borderLeftWidth: 2, gap: 9 },
  replyRow: { flexDirection: 'row', gap: 8, alignItems: 'flex-start' },
  replyName: { fontSize: 12, marginBottom: 2 },
  replyText: { fontSize: 13, lineHeight: 19 },
  replyComposer: { flexDirection: 'row', alignItems: 'flex-end', gap: 8, marginTop: 9 },
  flex: { flex: 1 },
  modalRoot: { flex: 1, justifyContent: 'flex-end' },
  modalBackdrop: { ...StyleSheet.absoluteFillObject, backgroundColor: 'rgba(0,0,0,0.4)' },
  modalSheet: {
    borderTopLeftRadius: 24,
    borderTopRightRadius: 24,
    borderWidth: 1,
    borderBottomWidth: 0,
    paddingHorizontal: 24,
    paddingTop: 12,
    paddingBottom: 34,
    gap: 14,
  },
  modalGrabber: { width: 40, height: 4, borderRadius: 2, alignSelf: 'center' },
  modalTitle: { fontSize: 17, textAlign: 'center' },
  modalStars: { flexDirection: 'row', justifyContent: 'center', gap: 10 },
  modalInput: {
    borderWidth: 1,
    borderRadius: 12,
    paddingHorizontal: 14,
    paddingVertical: 12,
    minHeight: 110,
    textAlignVertical: 'top',
    fontSize: 14,
  },
  modalActions: { flexDirection: 'row', gap: 10, marginTop: 4 },
  modalCancel: {
    flex: 1,
    height: 50,
    borderRadius: 12,
    borderWidth: 1,
    alignItems: 'center',
    justifyContent: 'center',
  },
  modalCancelText: { fontSize: 14 },
  modalSubmit: {
    flex: 1.4,
    height: 50,
    borderRadius: 12,
    alignItems: 'center',
    justifyContent: 'center',
  },
  modalSubmitText: { fontSize: 14 },
  ctaWrap: {
    position: 'absolute',
    left: 0,
    right: 0,
    bottom: 0,
    paddingHorizontal: 22,
    paddingTop: 16,
    paddingBottom: 22,
    zIndex: 5,
  },
  cta: {
    height: 54,
    borderRadius: 12,
    alignItems: 'center',
    justifyContent: 'center',
    shadowColor: '#6F4E37',
    shadowOpacity: 0.35,
    shadowRadius: 24,
    shadowOffset: { width: 0, height: 10 },
    elevation: 8,
  },
  ctaText: { fontSize: 16 },
});

