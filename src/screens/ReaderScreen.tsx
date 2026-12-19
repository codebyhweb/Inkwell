import React, { useCallback, useEffect, useRef, useState } from 'react';
import {
  ActivityIndicator,
  Modal,
  type NativeScrollEvent,
  type NativeSyntheticEvent,
  Pressable,
  ScrollView,
  StyleSheet,
  Text,
  View,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import Slider from '@react-native-community/slider';
import * as Speech from 'expo-speech';
import * as SecureStore from 'expo-secure-store';
import type { NativeStackScreenProps } from '@react-navigation/native-stack';
import { useTheme } from '../theme/ThemeContext';
import { useToast } from '../toast/ToastContext';
import { CloseIcon, PauseIcon, PlayIcon, BookmarkIcon } from '../components/Icon';
import {
  fetchChapter,
  fetchReaderPrefs,
  fetchStoryDetail,
  reportStory,
  saveReaderPrefs,
  fetchCelebration,
  toggleChapterBookmark,
  updateProgress,
  type ChapterMeta,
  type ReaderPrefs,
  type ReportReason,
} from '../services/api';
import { fonts, readerThemes } from '../theme/tokens';
import type { Chapter, CompletionCelebration } from '../services/api';
import type { RootStackParamList } from '../navigation/types';

type Props = NativeStackScreenProps<RootStackParamList, 'Reader'>;

const MIN_SIZE = 14;
const MAX_SIZE = 30;
const PREFS_KEY = 'inkwell.reader.prefs';

const MARGIN_GUTTER: Record<ReaderPrefs['margin'], number> = {
  compact: 16,
  comfortable: 24,
  wide: 36,
};

const DEFAULT_PREFS: ReaderPrefs = {
  theme: 'light',
  font: 'Lora',
  font_size: 19,
  line_height: 1.9,
  margin: 'comfortable',
  distraction_free: false,
};

const REPORT_REASONS: { value: ReportReason; label: string }[] = [
  { value: 'copyright', label: 'Copyright violation' },
  { value: 'explicit_content', label: 'Explicit content' },
  { value: 'harassment', label: 'Harassment' },
  { value: 'spam', label: 'Spam' },
  { value: 'misinformation', label: 'Misleading content' },
  { value: 'other', label: 'Something else' },
];

const ONES = [
  '', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten',
  'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen',
];
const TENS = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

function chapterWord(n: number): string {
  if (n < 20) {
    return ONES[n] || String(n);
  }
  const t = Math.floor(n / 10);
  const o = n % 10;
  return `${TENS[t]}${o ? ` ${ONES[o]}` : ''}`;
}

function minutesLeft(pct: number, readingTime: string): number {
  const m = readingTime.match(/(\d+)\s*min/i);
  if (m) {
    return Math.max(0, Math.round((parseInt(m[1], 10) * (100 - pct)) / 100));
  }
  const h = readingTime.match(/(\d+)\s*h/i);
  if (h) {
    return Math.max(0, Math.round(parseFloat(h[1]) * 60 * ((100 - pct) / 100)));
  }
  return 0;
}

function positionKey(storyUuid: string): string {
  return `inkwell.pos.${storyUuid}`;
}

export function ReaderScreen({ route, navigation }: Props) {
  const { story, initialChapter = 1 } = route.params;
  const { colors, fonts } = useTheme();
  const { showToast } = useToast();

  const [chapterNumber, setChapterNumber] = useState(initialChapter);
  const [chapter, setChapter] = useState<Chapter | null>(null);
  const [chapters, setChapters] = useState<ChapterMeta[]>([]);
  const [loading, setLoading] = useState(true);
  const [prefs, setPrefs] = useState<ReaderPrefs>(DEFAULT_PREFS);
  const [showControls, setShowControls] = useState(false);
  const [showToc, setShowToc] = useState(false);
  const [showReport, setShowReport] = useState(false);
  const [speaking, setSpeaking] = useState(false);
  const [paused, setPaused] = useState(false);
  const [chapterPct, setChapterPct] = useState(0);
  const [chapterSaved, setChapterSaved] = useState(false);
  const [celebration, setCelebration] = useState<CompletionCelebration | null>(null);
  const celebrated = useRef(false);

  const scrollRef = useRef<ScrollView | null>(null);
  const restoredFor = useRef<number | null>(null);
  const saveTimer = useRef<ReturnType<typeof setTimeout> | null>(null);
  const lastSavedPct = useRef<number>(-1);

  const stopAudio = useCallback(() => {
    Speech.stop();
    setSpeaking(false);
    setPaused(false);
  }, []);

  useEffect(() => {
    (async () => {
      try {
        const local = await SecureStore.getItemAsync(PREFS_KEY);
        if (local) {
          setPrefs({ ...DEFAULT_PREFS, ...(JSON.parse(local) as Partial<ReaderPrefs>) });
        }
      } catch {
        // keep defaults
      }

      try {
        const server = await fetchReaderPrefs();
        setPrefs((p) => ({ ...p, ...server.data }));
      } catch {
        // offline or anonymous — local prefs are enough
      }

      try {
        const detail = await fetchStoryDetail(story.uuid);
        setChapters(detail.data.chapters);
      } catch {
        // TOC stays empty; the chapter still loads
      }
    })();
  }, [story.uuid]);

  const persistPrefs = useCallback((next: ReaderPrefs) => {
    setPrefs(next);
    SecureStore.setItemAsync(PREFS_KEY, JSON.stringify(next)).catch(() => {});
    saveReaderPrefs(next).catch(() => {});
  }, []);

  const update = (patch: Partial<ReaderPrefs>) => persistPrefs({ ...prefs, ...patch });

  const loadChapter = useCallback(
    async (n: number) => {
      stopAudio();
      setLoading(true);
      setChapter(null);
      setChapterPct(0);
      lastSavedPct.current = -1;

      try {
        const res = await fetchChapter(story.uuid, n);
        setChapter(res.data.chapter);

        const total = Math.max(1, story.chapter_count);
        const pct = Math.min(100, Math.round(((n - 1) / total) * 100));
        updateProgress(story.uuid, {
          chapter_number: n,
          progress_percent: pct,
          duration_seconds: 60,
        }).catch(() => {});
      } catch {
        showToast('Could not load this chapter', 'error');
      } finally {
        setLoading(false);
      }
    },
    [story.uuid, story.chapter_count, stopAudio, showToast],
  );

  useEffect(() => {
    loadChapter(chapterNumber);
  }, [chapterNumber, loadChapter]);

  useEffect(() => () => stopAudio(), [stopAudio]);

  useEffect(() => {
    if (!chapter || restoredFor.current === chapterNumber) {
      return;
    }
    restoredFor.current = chapterNumber;

    (async () => {
      try {
        const raw = await SecureStore.getItemAsync(positionKey(story.uuid));
        if (!raw) {
          return;
        }
        const saved = JSON.parse(raw) as { chapter: number; pct: number };
        if (saved.chapter !== chapterNumber || !saved.pct) {
          return;
        }
        setTimeout(() => {
          scrollRef.current?.scrollToEnd({ animated: false });
          setTimeout(() => {
            scrollRef.current?.scrollTo({ y: 0, animated: false });
          }, 40);
        }, 90);
      } catch {
        // ignore
      }
    })();
  }, [chapter, chapterNumber, story.uuid]);

  const rt = readerThemes[prefs.theme];
  const bg = rt.bg;
  const text = rt.text;
  const family = prefs.font === 'Merriweather' ? fonts.serifAlt : fonts.serif;
  const lineHeight = Math.round(prefs.font_size * prefs.line_height);
  const gutter = MARGIN_GUTTER[prefs.margin];

  const darkTheme = prefs.theme === 'dark';
  const ctrlBg = darkTheme ? '#1C2438' : '#FFFFFF';
  const ctrlBorder = darkTheme ? 'rgba(255,255,255,0.14)' : '#E8DFD5';
  const segBg = darkTheme ? 'rgba(255,255,255,0.1)' : '#F3EDE5';

  const isSpeaking = speaking && !paused;
  const audioLabel = !speaking ? 'Listen to this chapter' : paused ? 'Paused' : 'Listening…';
  const pctDisplay = Math.round(chapterPct);
  const minLeft = minutesLeft(pctDisplay, chapter?.reading_time ?? '');
  const totalChapters = chapters.length || story.chapter_count;
  const hasPrev = chapterNumber > 1;
  const hasNext = chapterNumber < totalChapters;

  const toggleAudio = () => {
    if (!chapter) {
      return;
    }
    if (isSpeaking) {
      Speech.pause();
      setPaused(true);
    } else if (paused) {
      Speech.resume();
      setPaused(false);
    } else {
      Speech.speak(chapter.content, {
        language: 'en',
        rate: 0.95,
        onDone: () => {
          setSpeaking(false);
          setPaused(false);
        },
        onStopped: () => {
          setSpeaking(false);
          setPaused(false);
        },
        onError: () => {
          setSpeaking(false);
          setPaused(false);
        },
      });
      setSpeaking(true);
      setPaused(false);
    }
  };

  const persistPosition = async (pct: number) => {
    try {
      await SecureStore.setItemAsync(
        positionKey(story.uuid),
        JSON.stringify({ chapter: chapterNumber, pct, at: Date.now() }),
      );
    } catch {
      // non-fatal
    }
  };

  const reportProgress = (pct: number, force = false) => {
    setChapterPct(pct);

    if (!force && Math.abs(pct - lastSavedPct.current) < 4) {
      return;
    }
    lastSavedPct.current = pct;

    persistPosition(pct);
    if (!chapter) {
      return;
    }

    const overall = Math.min(
      100,
      Math.round(((chapterNumber - 1 + pct / 100) / Math.max(1, story.chapter_count)) * 100),
    );
    updateProgress(story.uuid, {
      chapter_number: chapterNumber,
      progress_percent: overall,
      duration_seconds: 60,
    })
      .then(() => {
        if (overall >= 100 && !celebrated.current) {
          celebrated.current = true;
          fetchCelebration(story.uuid)
            .then((res) => setCelebration(res.data))
            .catch(() => {});
        }
      })
      .catch(() => {});
  };

  const onScroll = (e: NativeSyntheticEvent<NativeScrollEvent>) => {
    const { contentOffset, contentSize, layoutMeasurement } = e.nativeEvent;
    const max = contentSize.height - layoutMeasurement.height;
    const pct = max <= 0 ? 100 : Math.min(100, Math.round((contentOffset.y / max) * 100));

    if (saveTimer.current) {
      clearTimeout(saveTimer.current);
    }
    saveTimer.current = setTimeout(() => reportProgress(pct, true), 700);
  };

  const openChapter = (n: number) => {
    setShowToc(false);
    setShowControls(false);
    setChapterNumber(n);
  };

  const onReport = async (reason: ReportReason) => {
    setShowReport(false);
    try {
      await reportStory(story.uuid, reason, '');
      showToast('Report submitted — thank you', 'success');
    } catch (e) {
      showToast(e instanceof Error ? e.message : 'Could not submit the report', 'error');
    }
  };

  const onToggleChapterBookmark = async () => {
    try {
      const res = await toggleChapterBookmark(story.uuid, chapterNumber);
      setChapterSaved(res.data.bookmarked);
      showToast(res.data.bookmarked ? 'Chapter bookmarked' : 'Bookmark removed', 'success');
    } catch {
      showToast('Could not bookmark this chapter', 'error');
    }
  };

  const paragraphs = chapter ? chapter.content.split(/\n\s*\n/) : [];

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: bg }]} edges={['top', 'bottom']}>
      {!prefs.distraction_free && (
        <View style={styles.topBar}>
          <Pressable style={styles.topSide} onPress={() => navigation.goBack()} hitSlop={8}>
            <Text style={[styles.backText, { color: text }]}>‹</Text>
          </Pressable>
          <Pressable style={styles.topTitleWrap} onPress={() => setShowToc(true)} hitSlop={8}>
            <Text style={[styles.topTitle, { color: text, fontFamily: fonts.bodySemi }]} numberOfLines={1}>
              {chapter ? `Ch. ${chapter.chapter_number} · ${chapter.title}` : story.title}
            </Text>
          </Pressable>
          <Pressable style={styles.topSide} onPress={() => setShowControls((v) => !v)} hitSlop={8}>
            <Text style={[styles.aaText, { color: text }]}>Aa</Text>
          </Pressable>
        </View>
      )}

      {loading && !chapter ? (
        <View style={styles.loading}>
          <ActivityIndicator color={colors.purple} />
        </View>
      ) : chapter ? (
        <>
          <ScrollView
            ref={scrollRef}
            showsVerticalScrollIndicator={false}
            contentContainerStyle={[styles.reader, { paddingHorizontal: gutter }]}
            onScroll={onScroll}
            scrollEventThrottle={120}
          >
            <Text style={[styles.chapterTitle, { color: text, fontFamily: fonts.serifBold }]}>
              Chapter {chapterWord(chapter.chapter_number)}
            </Text>
            {paragraphs.length > 0 ? (
              paragraphs.map((p, i) => (
                <Text
                  key={i}
                  style={[styles.body, { color: text, fontFamily: family, fontSize: prefs.font_size, lineHeight }]}
                >
                  {p.trim()}
                </Text>
              ))
            ) : (
              <Text style={[styles.body, { color: text, fontFamily: family, fontSize: prefs.font_size, lineHeight }]}>
                {chapter.content}
              </Text>
            )}

            <View style={styles.chapterNav}>
              <Pressable
                style={[styles.navBtn, { borderColor: ctrlBorder, opacity: hasPrev ? 1 : 0.35 }]}
                onPress={() => hasPrev && openChapter(chapterNumber - 1)}
                disabled={!hasPrev}
              >
                <Text style={[styles.navText, { color: text, fontFamily: fonts.bodySemi }]}>← Previous</Text>
              </Pressable>
              <Pressable
                style={[styles.navBtn, { borderColor: ctrlBorder, opacity: hasNext ? 1 : 0.35 }]}
                onPress={() => hasNext && openChapter(chapterNumber + 1)}
                disabled={!hasNext}
              >
                <Text style={[styles.navText, { color: text, fontFamily: fonts.bodySemi }]}>
                  {hasNext ? 'Next →' : 'Last chapter'}
                </Text>
              </Pressable>
            </View>
          </ScrollView>

          {!prefs.distraction_free && (
            <View
              style={[
                styles.bottomBar,
                { backgroundColor: bg, borderTopColor: darkTheme ? 'rgba(255,255,255,0.12)' : 'rgba(128,128,128,0.15)' },
              ]}
            >
              <View
                style={[styles.progressTrack, { backgroundColor: darkTheme ? 'rgba(255,255,255,0.15)' : 'rgba(128,128,128,0.2)' }]}
              >
                <View style={[styles.progressFill, { width: `${pctDisplay}%`, backgroundColor: colors.purple }]} />
              </View>
              <View style={styles.progressRow}>
                <Text style={[styles.progressText, { color: text }]}>{pctDisplay}% through chapter</Text>
                <Text style={[styles.progressText, { color: text }]}>~{minLeft} min left</Text>
              </View>
            </View>
          )}
        </>
      ) : (
        <View style={styles.loading}>
          <Text style={[styles.errorText, { color: text }]}>Could not load this chapter.</Text>
          <Pressable onPress={() => loadChapter(chapterNumber)}>
            <Text style={[styles.retryText, { color: colors.purple }]}>Retry</Text>
          </Pressable>
        </View>
      )}

      {showControls && (
        <View style={[styles.controls, { backgroundColor: ctrlBg, borderColor: ctrlBorder }]}>
          <View style={styles.controlRow}>
            <Text style={[styles.controlLabel, { color: text, fontFamily: fonts.bodySemi }]}>Theme</Text>
            <View style={styles.seg}>
              {(['light', 'sepia', 'dark'] as const).map((t) => (
                <Pressable
                  key={t}
                  style={[styles.segBtn, { backgroundColor: prefs.theme === t ? colors.purple : segBg }]}
                  onPress={() => update({ theme: t })}
                >
                  <View style={[styles.swatch, { backgroundColor: readerThemes[t].bg, borderColor: ctrlBorder }]} />
                  <Text style={[styles.segText, { color: prefs.theme === t ? '#fff' : text, fontFamily: fonts.bodyMedium }]}>
                    {readerThemes[t].label}
                  </Text>
                </Pressable>
              ))}
            </View>
          </View>

          <View style={styles.controlRow}>
            <Text style={[styles.controlLabel, { color: text, fontFamily: fonts.bodySemi }]}>Font</Text>
            <View style={styles.seg}>
              {(['Lora', 'Merriweather'] as const).map((f) => (
                <Pressable
                  key={f}
                  style={[styles.segBtn, { backgroundColor: prefs.font === f ? colors.purple : segBg }]}
                  onPress={() => update({ font: f })}
                >
                  <Text
                    style={[
                      styles.segText,
                      {
                        color: prefs.font === f ? '#fff' : text,
                        fontFamily: f === 'Lora' ? fonts.serif : fonts.serifAlt,
                      },
                    ]}
                  >
                    {f}
                  </Text>
                </Pressable>
              ))}
            </View>
          </View>

          <View style={styles.controlRow}>
            <Text style={[styles.controlLabel, { color: text, fontFamily: fonts.bodySemi }]}>Size</Text>
            <View style={styles.sizeSliderWrap}>
              <Pressable onPress={() => update({ font_size: Math.max(MIN_SIZE, prefs.font_size - 1) })} hitSlop={6}>
                <Text style={[styles.sizeText, { color: text, fontFamily: fonts.bodySemi }]}>A−</Text>
              </Pressable>
              <Slider
                style={styles.slider}
                minimumValue={MIN_SIZE}
                maximumValue={MAX_SIZE}
                step={1}
                value={prefs.font_size}
                onValueChange={(v) => update({ font_size: Math.round(v) })}
                minimumTrackTintColor={colors.purple}
                maximumTrackTintColor={segBg}
                thumbTintColor={colors.purple}
              />
              <Pressable onPress={() => update({ font_size: Math.min(MAX_SIZE, prefs.font_size + 1) })} hitSlop={6}>
                <Text style={[styles.sizeText, { color: text, fontFamily: fonts.bodySemi }]}>A+</Text>
              </Pressable>
            </View>
          </View>

          <View style={styles.controlRow}>
            <Text style={[styles.controlLabel, { color: text, fontFamily: fonts.bodySemi }]}>Spacing</Text>
            <View style={styles.seg}>
              {([1.5, 1.9, 2.3] as const).map((lh) => (
                <Pressable
                  key={lh}
                  style={[styles.segBtn, { backgroundColor: Math.abs(prefs.line_height - lh) < 0.05 ? colors.purple : segBg }]}
                  onPress={() => update({ line_height: lh })}
                >
                  <Text
                    style={[
                      styles.segText,
                      { color: Math.abs(prefs.line_height - lh) < 0.05 ? '#fff' : text, fontFamily: fonts.bodyMedium },
                    ]}
                  >
                    {lh === 1.5 ? 'Tight' : lh === 1.9 ? 'Normal' : 'Loose'}
                  </Text>
                </Pressable>
              ))}
            </View>
          </View>

          <View style={styles.controlRow}>
            <Text style={[styles.controlLabel, { color: text, fontFamily: fonts.bodySemi }]}>Margins</Text>
            <View style={styles.seg}>
              {(['compact', 'comfortable', 'wide'] as const).map((m) => (
                <Pressable
                  key={m}
                  style={[styles.segBtn, { backgroundColor: prefs.margin === m ? colors.purple : segBg }]}
                  onPress={() => update({ margin: m })}
                >
                  <Text
                    style={[
                      styles.segText,
                      { color: prefs.margin === m ? '#fff' : text, fontFamily: fonts.bodyMedium, textTransform: 'capitalize' },
                    ]}
                  >
                    {m}
                  </Text>
                </Pressable>
              ))}
            </View>
          </View>

          <View style={styles.controlRow}>
            <Text style={[styles.controlLabel, { color: text, fontFamily: fonts.bodySemi }]}>Listen</Text>
            <View style={styles.audioRow}>
              <Pressable style={[styles.audioBtn, { borderColor: text }]} onPress={toggleAudio}>
                {isSpeaking ? <PauseIcon size={16} color={text} /> : <PlayIcon size={16} color={text} />}
              </Pressable>
              <Text style={[styles.audioLabel, { color: text, fontFamily: fonts.bodyMedium }]} numberOfLines={1}>
                {audioLabel}
              </Text>
              {speaking ? (
                <Pressable onPress={stopAudio} hitSlop={8}>
                  <CloseIcon size={16} color={text} />
                </Pressable>
              ) : null}
            </View>
          </View>

          <View style={styles.controlActions}>
            <Pressable style={[styles.actionBtn, { borderColor: ctrlBorder }]} onPress={() => setShowToc(true)}>
              <Text style={[styles.actionText, { color: text, fontFamily: fonts.bodyMedium }]}>Contents</Text>
            </Pressable>
            <Pressable style={[styles.actionBtn, { borderColor: ctrlBorder }]} onPress={onToggleChapterBookmark}>
              <View style={styles.actionIconRow}>
                <BookmarkIcon size={14} color={chapterSaved ? text : ctrlBorder} filled={chapterSaved} />
                <Text style={[styles.actionText, { color: text, fontFamily: fonts.bodyMedium }]}>
                  {chapterSaved ? 'Bookmarked' : 'Bookmark'}
                </Text>
              </View>
            </Pressable>
            <Pressable
              style={[styles.actionBtn, { borderColor: ctrlBorder }]}
              onPress={() => {
                update({ distraction_free: true });
                setShowControls(false);
              }}
            >
              <Text style={[styles.actionText, { color: text, fontFamily: fonts.bodyMedium }]}>Focus mode</Text>
            </Pressable>
            <Pressable style={[styles.actionBtn, { borderColor: ctrlBorder }]} onPress={() => setShowReport(true)}>
              <Text style={[styles.actionText, { color: '#B3261E', fontFamily: fonts.bodyMedium }]}>Report</Text>
            </Pressable>
          </View>
        </View>
      )}

      {prefs.distraction_free && (
        <Pressable style={styles.focusExit} onPress={() => update({ distraction_free: false })} hitSlop={10}>
          <Text style={[styles.focusExitText, { color: text }]}>Exit focus</Text>
        </Pressable>
      )}

      <Modal visible={showToc} transparent animationType="slide" onRequestClose={() => setShowToc(false)}>
        <Pressable style={styles.sheetBackdrop} onPress={() => setShowToc(false)} />
        <View style={[styles.sheet, { backgroundColor: ctrlBg, borderColor: ctrlBorder }]}>
          <View style={styles.sheetHead}>
            <Text style={[styles.sheetTitle, { color: text, fontFamily: fonts.headingSemi }]}>Contents</Text>
            <Pressable onPress={() => setShowToc(false)} hitSlop={8}>
              <CloseIcon size={18} color={text} />
            </Pressable>
          </View>
          <ScrollView style={styles.tocList} showsVerticalScrollIndicator={false}>
            {chapters.map((c) => {
              const active = c.chapter_number === chapterNumber;
              return (
                <Pressable
                  key={c.uuid}
                  style={[styles.tocRow, active && { backgroundColor: colors.purple + '18' }]}
                  onPress={() => openChapter(c.chapter_number)}
                >
                  <Text style={[styles.tocNum, { color: active ? colors.purple : text, fontFamily: fonts.bodySemi }]}>
                    {String(c.chapter_number).padStart(2, '0')}
                  </Text>
                  <View style={styles.tocInfo}>
                    <Text
                      style={[styles.tocTitle, { color: active ? colors.purple : text, fontFamily: fonts.bodyMedium }]}
                      numberOfLines={1}
                    >
                      {c.title}
                    </Text>
                    <Text style={[styles.tocMeta, { color: text, fontFamily: fonts.body }]}>{c.reading_time}</Text>
                  </View>
                </Pressable>
              );
            })}
            {chapters.length === 0 && (
              <Text style={[styles.tocMeta, { color: text, padding: 16 }]}>No table of contents available.</Text>
            )}
          </ScrollView>
        </View>
      </Modal>

      <Modal
        visible={celebration !== null}
        transparent
        animationType="fade"
        onRequestClose={() => setCelebration(null)}
      >
        <Pressable style={styles.celebrateBackdrop} onPress={() => setCelebration(null)} />
        <View style={[styles.celebrateCard, { backgroundColor: ctrlBg, borderColor: ctrlBorder }]}>
          <Text style={[styles.celebrateEmoji, { color: text }]}>★</Text>
          <Text style={[styles.celebrateTitle, { color: text, fontFamily: fonts.heading }]}>Story complete</Text>
          <Text style={[styles.celebrateBody, { color: text, fontFamily: fonts.body }]}>
            You finished {celebration?.story_title}.
          </Text>
          <View style={styles.celebrateStats}>
            <View style={styles.celebrateStat}>
              <Text style={[styles.celebrateValue, { color: text, fontFamily: fonts.headingSemi }]}>
                {celebration?.chapters ?? 0}
              </Text>
              <Text style={[styles.celebrateLabel, { color: text }]}>chapters</Text>
            </View>
            <View style={styles.celebrateStat}>
              <Text style={[styles.celebrateValue, { color: text, fontFamily: fonts.headingSemi }]}>
                {celebration?.minutes ?? 0}
              </Text>
              <Text style={[styles.celebrateLabel, { color: text }]}>minutes</Text>
            </View>
            <View style={styles.celebrateStat}>
              <Text style={[styles.celebrateValue, { color: text, fontFamily: fonts.headingSemi }]}>
                {celebration?.books_completed ?? 0}
              </Text>
              <Text style={[styles.celebrateLabel, { color: text }]}>books read</Text>
            </View>
          </View>
          <Pressable style={[styles.celebrateBtn, { borderColor: text }]} onPress={() => setCelebration(null)}>
            <Text style={[styles.celebrateBtnText, { color: text, fontFamily: fonts.bodySemi }]}>Keep reading</Text>
          </Pressable>
        </View>
      </Modal>

      <Modal visible={showReport} transparent animationType="fade" onRequestClose={() => setShowReport(false)}>
        <Pressable style={styles.sheetBackdrop} onPress={() => setShowReport(false)} />
        <View style={[styles.reportCard, { backgroundColor: ctrlBg, borderColor: ctrlBorder }]}>
          <Text style={[styles.sheetTitle, { color: text, fontFamily: fonts.headingSemi }]}>Report this story</Text>
          <Text style={[styles.reportHint, { color: text }]}>Our moderation team reviews every report.</Text>
          {REPORT_REASONS.map((r) => (
            <Pressable key={r.value} style={[styles.reportRow, { borderColor: ctrlBorder }]} onPress={() => onReport(r.value)}>
              <Text style={[styles.reportText, { color: text, fontFamily: fonts.bodyMedium }]}>{r.label}</Text>
            </Pressable>
          ))}
        </View>
      </Modal>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1 },
  celebrateBackdrop: { ...StyleSheet.absoluteFillObject, backgroundColor: 'rgba(0,0,0,0.55)' },
  celebrateCard: {
    position: 'absolute',
    left: 26,
    right: 26,
    top: '26%',
    borderWidth: 1,
    borderRadius: 20,
    padding: 24,
    alignItems: 'center',
    gap: 6,
  },
  celebrateEmoji: { fontSize: 34, marginBottom: 2 },
  celebrateTitle: { fontSize: 21 },
  celebrateBody: { fontSize: 14, textAlign: 'center', opacity: 0.8, marginTop: 2 },
  celebrateStats: { flexDirection: 'row', gap: 26, marginTop: 16, marginBottom: 6 },
  celebrateStat: { alignItems: 'center' },
  celebrateValue: { fontSize: 20 },
  celebrateLabel: { fontSize: 10.5, opacity: 0.65, marginTop: 2 },
  celebrateBtn: { marginTop: 14, borderWidth: 1, borderRadius: 12, paddingHorizontal: 26, paddingVertical: 11 },
  celebrateBtnText: { fontSize: 13.5 },
  topBar: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: 12,
    paddingVertical: 6,
  },
  topSide: { width: 40, height: 36, alignItems: 'center', justifyContent: 'center' },
  topTitleWrap: { flex: 1, alignItems: 'center' },
  backText: { fontSize: 22 },
  topTitle: { fontSize: 13, opacity: 0.7 },
  aaText: { fontFamily: 'Poppins_700Bold', fontSize: 16 },
  loading: { flex: 1, alignItems: 'center', justifyContent: 'center', gap: 10 },
  reader: { paddingTop: 18, paddingBottom: 40 },
  chapterTitle: { fontSize: 24, lineHeight: 31, marginBottom: 22 },
  body: { marginBottom: 18 },
  chapterNav: { flexDirection: 'row', gap: 12, marginTop: 26 },
  navBtn: { flex: 1, borderWidth: 1, borderRadius: 12, paddingVertical: 12, alignItems: 'center' },
  navText: { fontSize: 13 },
  bottomBar: { paddingHorizontal: 22, paddingTop: 10, paddingBottom: 12, borderTopWidth: 1 },
  progressTrack: { height: 4, borderRadius: 2, overflow: 'hidden', marginBottom: 8 },
  progressFill: { height: '100%' },
  progressRow: { flexDirection: 'row', justifyContent: 'space-between' },
  progressText: { fontSize: 11, opacity: 0.6 },
  errorText: { fontSize: 15 },
  retryText: { fontSize: 15, fontWeight: '700', marginTop: 6 },
  controls: {
    position: 'absolute',
    left: 12,
    right: 12,
    bottom: 12,
    borderRadius: 18,
    borderWidth: 1,
    padding: 14,
    gap: 10,
  },
  controlRow: { flexDirection: 'row', alignItems: 'center', gap: 10 },
  controlLabel: { fontSize: 12, width: 62 },
  seg: { flexDirection: 'row', gap: 6, flex: 1 },
  segBtn: { flexDirection: 'row', alignItems: 'center', gap: 5, paddingHorizontal: 10, paddingVertical: 7, borderRadius: 9 },
  segText: { fontSize: 11.5 },
  swatch: { width: 10, height: 10, borderRadius: 5, borderWidth: 1 },
  sizeSliderWrap: { flex: 1, flexDirection: 'row', alignItems: 'center', gap: 6 },
  slider: { flex: 1, height: 30 },
  sizeText: { fontSize: 13 },
  audioRow: { flex: 1, flexDirection: 'row', alignItems: 'center', gap: 10 },
  audioBtn: { width: 30, height: 30, borderRadius: 15, borderWidth: 1, alignItems: 'center', justifyContent: 'center' },
  audioLabel: { flex: 1, fontSize: 12 },
  actionIconRow: { flexDirection: 'row', alignItems: 'center', gap: 6 },
  controlActions: { flexDirection: 'row', gap: 8, marginTop: 4 },
  actionBtn: { flex: 1, borderWidth: 1, borderRadius: 10, paddingVertical: 9, alignItems: 'center' },
  actionText: { fontSize: 12 },
  focusExit: { position: 'absolute', top: 8, right: 12, padding: 8, opacity: 0.35 },
  focusExitText: { fontSize: 11, letterSpacing: 0.4 },
  sheetBackdrop: { ...StyleSheet.absoluteFillObject, backgroundColor: 'rgba(0,0,0,0.4)' },
  sheet: {
    position: 'absolute',
    left: 0,
    right: 0,
    bottom: 0,
    maxHeight: '72%',
    borderTopLeftRadius: 22,
    borderTopRightRadius: 22,
    borderWidth: 1,
    paddingTop: 14,
    paddingBottom: 24,
  },
  sheetHead: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: 20,
    paddingBottom: 12,
  },
  sheetTitle: { fontSize: 16 },
  tocList: { paddingHorizontal: 12 },
  tocRow: { flexDirection: 'row', alignItems: 'center', gap: 12, paddingHorizontal: 12, paddingVertical: 11, borderRadius: 10 },
  tocNum: { fontSize: 13, width: 24 },
  tocInfo: { flex: 1 },
  tocTitle: { fontSize: 14 },
  tocMeta: { fontSize: 11, marginTop: 2, opacity: 0.6 },
  reportCard: {
    position: 'absolute',
    left: 20,
    right: 20,
    top: '22%',
    borderRadius: 18,
    borderWidth: 1,
    padding: 20,
    gap: 8,
  },
  reportHint: { fontSize: 12, opacity: 0.65, marginBottom: 4 },
  reportRow: { borderWidth: 1, borderRadius: 10, paddingVertical: 11, paddingHorizontal: 14 },
  reportText: { fontSize: 13 },
});
