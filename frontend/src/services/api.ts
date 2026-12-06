import { API_BASE_URL } from '../config/api';
import type { CoverVariant } from '../theme/tokens';

/** Envelope every NexaPHP API endpoint returns. */
export interface ApiEnvelope<T> {
  success: boolean;
  message: string;
  data: T;
}

// ---------------------------------------------------------------- Accounts

export type AccountType = 'reader' | 'writer' | 'admin';

export interface BaseAccount {
  id: number;
  uuid: string;
  email: string;
  avatar: string | null;
}

export interface ReaderAccount extends BaseAccount {
  username: string;
  bio: string | null;
  xp: number;
  level: number;
  coins: number;
  streak: number;
  total_reading_seconds: number;
}

export interface WriterAccount extends BaseAccount {
  pen_name: string;
  display_name: string | null;
  bio: string | null;
  verified: boolean;
  followers_count: number;
}

export type Account = ReaderAccount | WriterAccount;

export interface AuthResult {
  token: string;
  type: AccountType;
  account: Account;
}

export interface HealthData {
  app: string;
  status: string;
  framework: string;
  php: string;
  database: string;
  time: string;
}

export interface RegisterPayload {
  type: 'reader' | 'writer';
  username?: string;
  pen_name?: string;
  display_name?: string;
  email: string;
  password: string;
}

export interface LoginPayload {
  type: AccountType;
  email: string;
  password: string;
}

// --------------------------------------------------------------- Content

export interface Story {
  id: number;
  uuid: string;
  title: string;
  subtitle: string;
  author: string;
  writer_id: number;
  writer_uuid: string;
  writer_avatar: string | null;
  genre: string;
  rating: number;
  rating_count: number;
  views: number;
  likes: number;
  reading_time: string;
  cover: CoverVariant | string;
  status: string;
  completion_status: string;
  is_premium: boolean;
  is_featured: boolean;
  published_at: string;
  updated_at: string | null;
  age_rating: string;
  language_id: number | null;
  word_count: number;
  chapter_count: number;
}

export interface StoryWithProgress extends Story {
  progress: number;
  chapter_number?: number;
}

export interface Category {
  id: number;
  uuid: string;
  name: string;
  slug: string;
  story_count: number;
}

export interface Tag {
  id: number;
  uuid: string;
  name: string;
  slug: string;
  usage_count: number;
}

export interface ChapterMeta {
  uuid: string;
  chapter_number: number;
  title: string;
  word_count: number;
  reading_time: string;
  is_premium: boolean;
  views: number;
  likes: number;
  comments_count: number;
  published_at: string;
}

export interface Chapter extends ChapterMeta {
  id: number;
  content: string;
}

export interface FeaturedWriter {
  uuid: string;
  pen_name: string;
  avatar: string | null;
  bio: string | null;
  verified: boolean;
  followers_count: number;
  story_count: number;
}

export interface HomeGenre {
  id: number;
  uuid: string;
  name: string;
  slug: string;
  story_count: number;
}

export interface HomeGreeting {
  time_of_day: string;
  name: string | null;
  text: string;
}

export interface HomeData {
  greeting: HomeGreeting;
  continue_reading: StoryWithProgress[];
  trending: Story[];
  popular_this_week: Story[];
  recently_updated: Story[];
  new_releases: Story[];
  recommended: Story[];
  picks: Story[];
  genres: HomeGenre[];
  completed: Story[];
  featured_writers: FeaturedWriter[];
  recently_added: Story[];
}

export interface StoryListResult {
  items: Story[];
  meta: { total: number; page: number; limit: number; pages: number };
}

export interface Review {
  uuid: string;
  title: string | null;
  body: string;
  rating: number;
  helpful_count: number;
  reader_name: string;
  reader_avatar: string | null;
  created_at: string;
}

export interface StoryDetailResult {
  story: Story;
  bookmarked: boolean;
  following: boolean;
  my_review: Review | null;
  reviews: Review[];
  comments: Comment[];
  genres: GenreRef[];
  tags: GenreRef[];
  related: Story[];
  chapters: ChapterMeta[];
}

export interface GenreRef {
  id: number;
  uuid: string;
  name: string;
  slug: string;
}

export interface Comment {
  uuid: string;
  body: string;
  likes: number;
  is_pinned: boolean;
  chapter_id: number | null;
  reader_name: string;
  reader_avatar: string | null;
  created_at: string;
}

export interface CommentReply {
  id: number;
  uuid: string;
  body: string;
  likes: number;
  created_at: string;
  reader_name: string;
  reader_avatar: string | null;
  mine: boolean;
}

export interface CommentThread {
  id: number;
  uuid: string;
  body: string;
  likes: number;
  is_pinned: boolean;
  chapter_id: number | null;
  reader_name: string;
  reader_avatar: string | null;
  created_at: string;
  updated_at: string | null;
  mine: boolean;
  my_reaction: string | null;
  replies: CommentReply[];
}

export interface RatingRule {
  require_reading: boolean;
  min_progress: number;
  min_chapters: number;
  allow_self_review: boolean;
}

export interface RatingEligibility {
  can_rate: boolean;
  reason: string | null;
  rule: RatingRule;
  my_review: Review | null;
}

export interface PublicProfileStats {
  stories_published?: number;
  chapters_published?: number;
  words_published?: number;
  followers: number;
  following: number;
  total_reads?: number;
  avg_rating?: number;
  total_likes?: number;
  books_read?: number;
  reading_seconds?: number;
}

export interface PublicReadingItem {
  title: string;
  story_uuid: string;
  progress: number;
  last_read_at: string;
}

export interface PublicList {
  uuid: string;
  name: string;
  description: string | null;
  item_count: number;
}

export interface PublicProfile {
  type: 'writer' | 'reader';
  uuid: string;
  display_name: string;
  handle: string;
  avatar: string | null;
  bio: string | null;
  website?: string | null;
  social_links?: { label: string; url: string }[];
  genre_focus?: string | null;
  verified?: boolean;
  level?: number;
  xp?: number;
  streak?: number;
  public_profile: boolean;
  shares_reading?: boolean;
  member_since: string;
  stats: PublicProfileStats;
  stories?: Story[];
  reviews?: Review[];
  badges?: { name: string; icon: string; rarity: string }[];
  reading_lists: PublicList[];
  reading_history: PublicReadingItem[];
  following?: boolean;
}

export interface Challenge {
  uuid: string;
  title: string;
  description: string;
  metric: string;
  target: number;
  unit: string;
  icon: string;
  starts_at: string;
  ends_at: string;
  participants_count: number;
  is_featured: boolean;
  joined: boolean;
  progress: number;
  percent: number;
  completed: boolean;
  completed_at: string | null;
  days_left: number;
}

export interface ChallengesResult {
  active: Challenge[];
  all: Challenge[];
}

export interface ClubPost {
  uuid: string;
  body: string;
  likes: number;
  reader_name: string;
  reader_avatar: string | null;
  created_at: string;
}

export interface Club {
  uuid: string;
  name: string;
  slug: string;
  description: string;
  cover: string | null;
  category_name: string | null;
  members_count: number;
  posts_count: number;
  is_featured: boolean;
  joined: boolean;
  current_story: { uuid: string; title: string; cover: string | null } | null;
  posts?: ClubPost[];
}

export interface ChapterResult {
  story: Story;
  chapter: Chapter;
}

export interface LibraryItem extends Story {
  progress?: number;
  last_read_at?: string | null;
  saved_at?: string | null;
}

export interface ChapterBookmark {
  uuid: string;
  bookmarked_at: string;
  story_uuid: string;
  story_title: string;
  cover: string;
  chapter_uuid: string;
  chapter_number: number;
  chapter_title: string;
}

export interface ReadingList {
  uuid: string;
  name: string;
  description: string | null;
  visibility: string;
  item_count: number;
}

export interface ReadingListDetail {
  uuid: string;
  name: string;
  description: string | null;
  visibility: string;
  stories: Story[];
}

export interface LibraryData {
  reading: LibraryItem[];
  done: LibraryItem[];
  saved: LibraryItem[];
  favorites: LibraryItem[];
  chapter_bookmarks: ChapterBookmark[];
  lists: ReadingList[];
}

export interface WriterProfile {
  writer: {
    uuid: string;
    pen_name: string;
    display_name: string | null;
    avatar: string | null;
    bio: string | null;
    website: string | null;
    genre_focus: string | null;
    verified: boolean;
    followers_count: number;
    created_at: string;
  };
  stats: {
    story_count: number;
    total_views: number;
    avg_rating: number;
    total_likes: number;
  };
  stories: Story[];
}

export interface ReaderStats {
  books_read: number;
  reading_seconds: number;
  day_streak: number;
  words_read: number;
  followers_count: number;
  following_count: number;
}

export interface Badge {
  id: number;
  uuid: string;
  name: string;
  slug: string;
  description: string;
  icon: string;
  rarity: string;
  earned: boolean;
}

/** A story row in the reader's reading history. */
export interface HistoryItem extends Story {
  progress: number;
  chapter_number: number;
  chapter_title: string;
  last_read_at: string | null;
}

/** A single entry in the reader's notification inbox. */
export interface AppNotification {
  uuid: string;
  type: string; // new_chapter | follow | badge_earned | welcome | premium | ...
  data: Record<string, unknown>;
  url: string | null;
  is_read: boolean;
  read_at: string | null;
  created_at: string;
  actor_name: string | null;
  actor_avatar: string | null;
}

// ----------------------------------------------------------------- Client

let authToken: string | null = null;

/** Attach/clear the bearer token used on every request. */
export function setAuthToken(token: string | null): void {
  authToken = token;
}

export class ApiError extends Error {
  constructor(
    public status: number,
    message: string,
  ) {
    super(message);
    this.name = 'ApiError';
  }
}

interface RequestOptions {
  method?: 'GET' | 'POST' | 'PUT' | 'DELETE';
  body?: unknown;
}

async function request<T>(path: string, options: RequestOptions = {}): Promise<ApiEnvelope<T>> {
  const headers: Record<string, string> = { Accept: 'application/json' };
  let body: string | undefined;

  if (options.body !== undefined) {
    headers['Content-Type'] = 'application/json';
    body = JSON.stringify(options.body);
  }
  if (authToken) {
    headers.Authorization = `Bearer ${authToken}`;
  }

  let res: Response;
  try {
    res = await fetch(`${API_BASE_URL}${path}`, {
      method: options.method ?? 'GET',
      headers,
      body,
    });
  } catch {
    throw new ApiError(0, 'Network error — is the backend running?');
  }

  const text = await res.text();
  let data: ApiEnvelope<T> | null = null;
  try {
    data = JSON.parse(text) as ApiEnvelope<T>;
  } catch {
    // Non-JSON response
  }

  if (!data || !res.ok || data.success === false) {
    throw new ApiError(res.status, data?.message ?? `Request failed (${res.status})`);
  }

  return data;
}

export function apiGet<T>(path: string): Promise<ApiEnvelope<T>> {
  return request<T>(path);
}

export function apiPost<T>(path: string, body: unknown): Promise<ApiEnvelope<T>> {
  return request<T>(path, { method: 'POST', body });
}

type QueryValue = string | number | boolean | string[] | undefined;

function withQuery(path: string, params?: Record<string, QueryValue>): string {
  if (!params) {
    return path;
  }
  const parts: string[] = [];
  Object.entries(params).forEach(([k, v]) => {
    if (v === undefined || v === '') {
      return;
    }
    if (Array.isArray(v)) {
      v.filter((item) => item !== '').forEach((item) => {
        parts.push(`${encodeURIComponent(k)}=${encodeURIComponent(item)}`);
      });
      return;
    }
    parts.push(`${encodeURIComponent(k)}=${encodeURIComponent(String(v))}`);
  });
  return parts.length ? `${path}?${parts.join('&')}` : path;
}

// ------------------------------------------------------------------ Auth

export function register(payload: RegisterPayload): Promise<ApiEnvelope<AuthResult>> {
  return apiPost<AuthResult>('/register', payload);
}

export function login(payload: LoginPayload): Promise<ApiEnvelope<AuthResult>> {
  return apiPost<AuthResult>('/login', payload);
}

export function me(): Promise<ApiEnvelope<{ type: AccountType; account: Account }>> {
  return apiGet('/me');
}

export function logout(): Promise<ApiEnvelope<unknown>> {
  return apiPost<unknown>('/logout', {});
}

// ---------------------------------------------------------------- Content

export interface PublicSettings {
  site_name?: string;
  site_tagline?: string;
  site_description?: string;
  support_email?: string;
  publication_policy?: string;
  comments_enabled?: string | boolean;
  monetization_enabled?: string | boolean;
  registration_open?: string | boolean;
  terms_url?: string;
  privacy_url?: string;
  [key: string]: string | boolean | undefined;
}

export function fetchPublicSettings(): Promise<ApiEnvelope<PublicSettings>> {
  return apiGet<PublicSettings>('/public-settings');
}

export function fetchHome(): Promise<ApiEnvelope<HomeData>> {
  return apiGet<HomeData>('/home');
}

export interface StoryFilters {
  q?: string;
  genre?: string[];
  tag?: string;
  language?: string;
  completion?: 'ongoing' | 'completed' | 'hiatus';
  premium?: 0 | 1;
  min_rating?: number;
  age_limit?: 'all' | 'teen' | 'mature';
  sort?: 'trending' | 'latest' | 'updated' | 'reads' | 'rating';
  page?: number;
  limit?: number;
}

export interface LanguageOption {
  id: number;
  name: string;
  code: string;
  story_count: number;
}

export interface TagOption {
  id: number;
  uuid: string;
  name: string;
  slug: string;
  usage_count: number;
}

export function fetchStories(
  params?: StoryFilters,
): Promise<ApiEnvelope<StoryListResult>> {
  return apiGet<StoryListResult>(withQuery('/stories', params as Record<string, QueryValue>));
}

export function fetchLanguages(): Promise<ApiEnvelope<{ languages: LanguageOption[] }>> {
  return apiGet<{ languages: LanguageOption[] }>('/languages');
}

export function fetchStoryDetail(uuid: string): Promise<ApiEnvelope<StoryDetailResult>> {
  return apiGet<StoryDetailResult>(`/stories/${uuid}`);
}

export function fetchChapter(storyUuid: string, number: number): Promise<ApiEnvelope<ChapterResult>> {
  return apiGet<ChapterResult>(`/stories/${storyUuid}/chapter/${number}`);
}

// ------------------------------------------------------- Story engagement

export type ReportReason =
  | 'copyright'
  | 'explicit_content'
  | 'harassment'
  | 'spam'
  | 'misinformation'
  | 'other';

export function toggleFollowWriter(writerUuid: string): Promise<ApiEnvelope<{ following: boolean }>> {
  return apiPost(`/writers/${writerUuid}/follow`, {});
}

export function reportStory(
  storyUuid: string,
  reason: ReportReason,
  details: string,
): Promise<ApiEnvelope<Record<string, never>>> {
  return apiPost(`/stories/${storyUuid}/report`, { reason, details });
}

// ---------------------------------------------------- Reader preferences

export interface ReaderPrefs {
  theme: 'light' | 'sepia' | 'dark';
  font: 'Lora' | 'Merriweather';
  font_size: number;
  line_height: number;
  margin: 'compact' | 'comfortable' | 'wide';
  distraction_free: boolean;
}

export function fetchReaderPrefs(): Promise<ApiEnvelope<ReaderPrefs>> {
  return apiGet<ReaderPrefs>('/account/reader-prefs');
}

export function saveReaderPrefs(payload: Partial<ReaderPrefs>): Promise<ApiEnvelope<ReaderPrefs>> {
  return apiPost<ReaderPrefs>('/account/reader-prefs', payload);
}

export function fetchLibrary(): Promise<ApiEnvelope<LibraryData>> {
  return apiGet<LibraryData>('/library');
}

export function fetchCategories(): Promise<ApiEnvelope<{ categories: Category[] }>> {
  return apiGet('/categories');
}

export function fetchTags(): Promise<ApiEnvelope<{ tags: Tag[] }>> {
  return apiGet('/tags');
}

export function updateProgress(
  storyUuid: string,
  payload: { chapter_number: number; position?: number; progress_percent: number; duration_seconds?: number },
): Promise<ApiEnvelope<{ progress: number; chapter_number: number }>> {
  return apiPost(`/stories/${storyUuid}/progress`, payload);
}

export function toggleBookmark(storyUuid: string): Promise<ApiEnvelope<{ bookmarked: boolean }>> {
  return apiPost(`/stories/${storyUuid}/bookmark`, {});
}

export function toggleFavorite(storyUuid: string): Promise<ApiEnvelope<{ favorite: boolean }>> {
  return apiPost(`/stories/${storyUuid}/favorite`, {});
}

export function toggleChapterBookmark(
  storyUuid: string,
  chapterNumber: number,
): Promise<ApiEnvelope<{ bookmarked: boolean }>> {
  return apiPost(`/stories/${storyUuid}/chapters/${chapterNumber}/bookmark`, {});
}

// -------------------------------------------------------- Reading lists

export function fetchReadingLists(): Promise<ApiEnvelope<{ lists: ReadingList[] }>> {
  return apiGet<{ lists: ReadingList[] }>('/library/lists');
}

export function createReadingList(
  payload: { name: string; description?: string; visibility?: 'private' | 'public' },
): Promise<ApiEnvelope<{ lists: ReadingList[] }>> {
  return apiPost<{ lists: ReadingList[] }>('/library/lists', payload);
}

export function fetchReadingList(uuid: string): Promise<ApiEnvelope<{ list: ReadingListDetail }>> {
  return apiGet<{ list: ReadingListDetail }>(`/library/lists/${uuid}`);
}

export function deleteReadingList(uuid: string): Promise<ApiEnvelope<{ lists: ReadingList[] }>> {
  return apiPost<{ lists: ReadingList[] }>(`/library/lists/${uuid}/delete`, {});
}

export function addToReadingList(
  listUuid: string,
  storyUuid: string,
): Promise<ApiEnvelope<{ list: ReadingListDetail }>> {
  return apiPost<{ list: ReadingListDetail }>(`/library/lists/${listUuid}/items`, { story_uuid: storyUuid });
}

export function removeFromReadingList(
  listUuid: string,
  storyUuid: string,
): Promise<ApiEnvelope<{ list: ReadingListDetail }>> {
  return apiPost<{ list: ReadingListDetail }>(`/library/lists/${listUuid}/items/${storyUuid}/remove`, {});
}

// -------------------------------------------------------------- Interests

export interface InterestCategory extends Category {
  selected: boolean;
}

export function fetchInterests(): Promise<ApiEnvelope<{ categories: InterestCategory[] }>> {
  return apiGet('/interests');
}

export function saveInterests(
  categoryIds: number[],
): Promise<ApiEnvelope<{ selected: number[] }>> {
  return apiPost('/interests', { categories: categoryIds });
}

export function fetchRecommendations(): Promise<ApiEnvelope<{ stories: Story[] }>> {
  return apiGet('/recommendations');
}

// ----------------------------------------------------------------- Writers

export function fetchWriterProfile(uuid: string): Promise<ApiEnvelope<WriterProfile>> {
  return apiGet<WriterProfile>(`/writers/${uuid}`);
}

// ----------------------------------------------------------------- Reviews

export function submitReview(
  storyUuid: string,
  payload: { rating: number; title?: string; body: string },
): Promise<ApiEnvelope<{ story: Story; my_review: Review | null; reviews: Review[] }>> {
  return apiPost(`/stories/${storyUuid}/review`, payload);
}

// --------------------------------------------------------------- Comments

export function postComment(
  storyUuid: string,
  body: string,
  chapterId?: number | null,
): Promise<ApiEnvelope<{ comments: Comment[] }>> {
  return apiPost(`/stories/${storyUuid}/comments`, { body, chapter_id: chapterId ?? null });
}

export function fetchCommentThreads(
  storyUuid: string,
): Promise<ApiEnvelope<{ comments: CommentThread[]; eligibility: RatingRule }>> {
  return apiGet(`/stories/${storyUuid}/threads`);
}

export function replyToComment(
  storyUuid: string,
  commentUuid: string,
  body: string,
): Promise<ApiEnvelope<{ comments: CommentThread[] }>> {
  return apiPost(`/stories/${storyUuid}/comments/${commentUuid}/reply`, { body });
}

export function reactToComment(
  storyUuid: string,
  commentUuid: string,
  reaction: 'like' | 'love' | 'insightful',
): Promise<ApiEnvelope<{ reaction: string; count: number }>> {
  return apiPost(`/stories/${storyUuid}/comments/${commentUuid}/react`, { reaction });
}

export function editComment(
  storyUuid: string,
  commentUuid: string,
  body: string,
): Promise<ApiEnvelope<{ comments: CommentThread[] }>> {
  return apiPost(`/stories/${storyUuid}/comments/edit`, { comment_uuid: commentUuid, body });
}

export function deleteComment(
  storyUuid: string,
  commentUuid: string,
  kind: 'comment' | 'reply' = 'comment',
): Promise<ApiEnvelope<{ comments: CommentThread[] }>> {
  return apiPost(`/stories/${storyUuid}/comments/delete`, { comment_uuid: commentUuid, kind });
}

export function fetchRatingEligibility(storyUuid: string): Promise<ApiEnvelope<RatingEligibility>> {
  return apiGet<RatingEligibility>(`/stories/${storyUuid}/eligibility`);
}

export function fetchPublicWriter(uuid: string): Promise<ApiEnvelope<PublicProfile>> {
  return apiGet<PublicProfile>(`/writers/${uuid}`);
}

export function fetchPublicReader(uuid: string): Promise<ApiEnvelope<PublicProfile>> {
  return apiGet<PublicProfile>(`/readers/${uuid}`);
}

export interface ReadingGoal {
  daily_goal_minutes: number;
  daily_goal_chapters: number;
  reminders: boolean;
}

export interface TodayProgress {
  minutes_read: number;
  chapters_completed: number;
  sessions: number;
  goal_minutes: number;
  goal_chapters: number;
  minutes_progress: number;
  goal_met: boolean;
}

export interface StreakInfo {
  current_streak: number;
  longest_streak: number;
  last_active_day: string | null;
  active_today: boolean;
}

export interface Milestone {
  key: string;
  label: string;
  target: number;
  value: number;
  unit: string;
  progress: number;
  earned: boolean;
}

export interface GamificationSummary {
  today: TodayProgress;
  streak: StreakInfo;
  milestones: Milestone[];
  next_milestone: Milestone | null;
  earned_count: number;
  goal: ReadingGoal;
}

export interface CompletionCelebration {
  story_uuid: string;
  story_title: string;
  chapters: number;
  minutes: number;
  books_completed: number;
  streak: number;
}

export function fetchGamification(): Promise<ApiEnvelope<GamificationSummary>> {
  return apiGet<GamificationSummary>('/gamification');
}

export function saveReadingGoal(
  payload: Partial<ReadingGoal>,
): Promise<ApiEnvelope<{ goal: ReadingGoal; today: TodayProgress }>> {
  return apiPost('/gamification/goal', payload);
}

export function checkInStreak(): Promise<ApiEnvelope<{ streak: StreakInfo; today: TodayProgress }>> {
  return apiPost('/gamification/check-in', {});
}

export function fetchCelebration(storyUuid: string): Promise<ApiEnvelope<CompletionCelebration>> {
  return apiGet<CompletionCelebration>(`/stories/${storyUuid}/celebration`);
}

// ------------------------------------------------------------- Challenges

export function fetchChallenges(): Promise<ApiEnvelope<ChallengesResult>> {
  return apiGet<ChallengesResult>('/challenges');
}

export function joinChallenge(uuid: string): Promise<ApiEnvelope<ChallengesResult>> {
  return apiPost<ChallengesResult>(`/challenges/${uuid}/join`, {});
}

// -------------------------------------------------------------- Book clubs

export function fetchClubs(): Promise<ApiEnvelope<{ clubs: Club[] }>> {
  return apiGet<{ clubs: Club[] }>('/clubs');
}

export function fetchClub(uuid: string): Promise<ApiEnvelope<{ club: Club }>> {
  return apiGet<{ club: Club }>(`/clubs/${uuid}`);
}

export function toggleClubJoin(uuid: string): Promise<ApiEnvelope<{ club: Club }>> {
  return apiPost<{ club: Club }>(`/clubs/${uuid}/join`, {});
}

export function postClubMessage(uuid: string, body: string): Promise<ApiEnvelope<{ club: Club }>> {
  return apiPost<{ club: Club }>(`/clubs/${uuid}/posts`, { body });
}

export interface AccountSettings {
  notify_new_chapters: boolean;
  notify_follows: boolean;
  notify_achievements: boolean;
  privacy_public_profile: boolean;
  privacy_show_reading: boolean;
  email_verified: boolean;
  deletion_requested_at: string | null;
}

export interface BlockedUser {
  uuid: string;
  name: string;
  avatar: string | null;
  type: 'reader' | 'writer';
  target_id: number;
}

// ------------------------------------------------------- Account security

export function fetchAccountSettings(): Promise<ApiEnvelope<AccountSettings>> {
  return apiGet<AccountSettings>('/account/settings');
}

export function saveAccountSettings(
  payload: Partial<AccountSettings>,
): Promise<ApiEnvelope<AccountSettings>> {
  return apiPost<AccountSettings>('/account/settings', payload);
}

export function changePassword(
  currentPassword: string,
  password: string,
): Promise<ApiEnvelope<Record<string, never>>> {
  return apiPost('/account/password', { current_password: currentPassword, password });
}

export function forgotPassword(email: string): Promise<ApiEnvelope<Record<string, never>>> {
  return apiPost('/account/forgot-password', { email });
}

export function resetPassword(token: string, password: string): Promise<ApiEnvelope<Record<string, never>>> {
  return apiPost('/account/reset-password', { token, password });
}

export function verifyEmail(token: string): Promise<ApiEnvelope<{ id: number; type: string }>> {
  return apiPost('/account/verify-email', { token });
}

export function resendVerification(): Promise<ApiEnvelope<Record<string, never>>> {
  return apiPost('/account/resend-verification', {});
}

export function deactivateAccount(): Promise<ApiEnvelope<Record<string, never>>> {
  return apiPost('/account/deactivate', {});
}

export function requestAccountDeletion(): Promise<ApiEnvelope<Record<string, never>>> {
  return apiPost('/account/request-deletion', {});
}

export function fetchBlockedUsers(): Promise<ApiEnvelope<BlockedUser[]>> {
  return apiGet<BlockedUser[]>('/account/blocked');
}

export function blockUser(type: 'reader' | 'writer', id: number): Promise<ApiEnvelope<BlockedUser[]>> {
  return apiPost<BlockedUser[]>('/account/block', { type, id });
}

export function unblockUser(type: 'reader' | 'writer', id: number): Promise<ApiEnvelope<BlockedUser[]>> {
  return apiPost<BlockedUser[]>('/account/unblock', { type, id });
}

// ----------------------------------------------------------------- Profile

export function fetchProfileStats(): Promise<ApiEnvelope<ReaderStats>> {
  return apiGet<ReaderStats>('/profile/stats');
}

export function fetchProfileBadges(): Promise<ApiEnvelope<Badge[]>> {
  return apiGet<Badge[]>('/profile/badges');
}

export function updateProfile(payload: {
  username?: string;
  bio?: string;
  avatar?: string;
}): Promise<ApiEnvelope<Account>> {
  return apiPost<Account>('/profile/update', payload);
}

/** Upload a compressed avatar as a base64 `data:` URI (JPEG/PNG/WebP). */
export function uploadAvatar(imageDataUri: string): Promise<ApiEnvelope<Account>> {
  return apiPost<Account>('/profile/avatar', { image: imageDataUri });
}

// ------------------------------------------------------------ History

export function fetchHistory(): Promise<ApiEnvelope<HistoryItem[]>> {
  return apiGet<HistoryItem[]>('/history');
}

// ------------------------------------------------------ Notifications

export function fetchNotifications(): Promise<ApiEnvelope<AppNotification[]>> {
  return apiGet<AppNotification[]>('/notifications');
}

export function markNotificationsRead(ids?: string[]): Promise<ApiEnvelope<{ updated: number }>> {
  return apiPost('/notifications/read', { ids: ids ?? [] });
}

// ---------------------------------------------------------------- Health

export function fetchHealth(): Promise<ApiEnvelope<HealthData>> {
  return apiGet<HealthData>('/health');
}
