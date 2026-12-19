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
// Local standalone implementation. No backend or network request is required.
let authToken: string | null = null;
export function setAuthToken(token: string | null): void { authToken = token; }

export class ApiError extends Error {
  constructor(public status: number, message: string) { super(message); this.name = 'ApiError'; }
}

const now = () => new Date().toISOString();
const env = <T,>(data: T, message = 'OK'): ApiEnvelope<T> => ({ success: true, message, data });
const images = ['purple', 'coral', 'blue', 'green', 'rose', 'dark', 'amber', 'teal'] as CoverVariant[];

const storyList: Story[] = [
  { id: 1, uuid: 'story-1', title: 'The Lantern Keeper', subtitle: 'A quiet light in a restless city', author: 'Mina Hart', writer_id: 11, writer_uuid: 'writer-1', writer_avatar: null, genre: 'Fantasy', rating: 4.8, rating_count: 128, views: 4200, likes: 380, reading_time: '4h 12m', cover: 'purple', status: 'ongoing', completion_status: 'ongoing', is_premium: false, is_featured: true, published_at: now(), updated_at: now(), age_rating: 'Teen', language_id: 1, word_count: 42000, chapter_count: 18 },
  { id: 2, uuid: 'story-2', title: 'Letters to the Tide', subtitle: 'Every wave carries a secret', author: 'Noah Vale', writer_id: 12, writer_uuid: 'writer-2', writer_avatar: null, genre: 'Romance', rating: 4.6, rating_count: 86, views: 2900, likes: 240, reading_time: '3h 45m', cover: 'coral', status: 'completed', completion_status: 'completed', is_premium: false, is_featured: false, published_at: now(), updated_at: now(), age_rating: 'All', language_id: 1, word_count: 31000, chapter_count: 14 },
];
const categories: Category[] = [
  { id: 1, uuid: 'cat-1', name: 'Fantasy', slug: 'fantasy', story_count: 12 },
  { id: 2, uuid: 'cat-2', name: 'Romance', slug: 'romance', story_count: 9 },
  { id: 3, uuid: 'cat-3', name: 'Mystery', slug: 'mystery', story_count: 7 },
];
const readerAccount: ReaderAccount = { id: 1, uuid: 'reader-1', email: 'reader@inkwell.local', avatar: null, username: 'LocalReader', bio: 'Reading locally.', xp: 120, level: 2, coins: 50, streak: 2, total_reading_seconds: 3600 };
const current = { authenticated: false, type: 'reader' as AccountType, account: readerAccount as Account };
const state: { books: Record<string, boolean>; favorites: Record<string, boolean>; history: HistoryItem[]; lists: ReadingList[]; settings: AccountSettings; prefs: ReaderPrefs; goal: ReadingGoal } = {
  books: {}, favorites: {}, history: [], lists: [],
  settings: { notify_new_chapters: true, notify_follows: true, notify_achievements: true, privacy_public_profile: false, privacy_show_reading: false, email_verified: true, deletion_requested_at: null },
  prefs: { theme: 'light', font: 'Lora', font_size: 18, line_height: 1.6, margin: 'comfortable', distraction_free: false },
  goal: { daily_goal_minutes: 20, daily_goal_chapters: 2, reminders: true },
};
const chapters = (story: Story): ChapterMeta[] => Array.from({ length: Math.max(1, Math.min(5, story.chapter_count)) }, (_, i) => ({ uuid: `${story.uuid}-c${i + 1}`, chapter_number: i + 1, title: `Chapter ${i + 1}`, word_count: 2200, reading_time: '9 min', is_premium: false, views: 120, likes: 12, comments_count: 0, published_at: now() }));
const home = (): HomeData => ({ greeting: { time_of_day: 'Evening', name: current.account && 'username' in current.account ? current.account.username : null, text: 'Your next great read is waiting.' }, continue_reading: [], trending: storyList, popular_this_week: storyList, recently_updated: storyList, new_releases: storyList, recommended: storyList, picks: storyList, genres: categories.map(c => ({ id: c.id, uuid: c.uuid, name: c.name, slug: c.slug, story_count: c.story_count })), completed: storyList.filter(s => s.completion_status === 'completed'), featured_writers: [{ uuid: 'writer-1', pen_name: 'Mina Hart', avatar: null, bio: 'Fantasy writer.', verified: true, followers_count: 120, story_count: 1 }], recently_added: storyList });

export function apiGet<T>(_path: string): Promise<ApiEnvelope<T>> { return Promise.resolve(env({} as T)); }
export function apiPost<T>(_path: string, _body: unknown): Promise<ApiEnvelope<T>> { return Promise.resolve(env({} as T)); }

export function register(payload: RegisterPayload): Promise<ApiEnvelope<AuthResult>> {
  current.authenticated = true; current.type = payload.type;
  const account = payload.type === 'writer' ? { id: 11, uuid: 'writer-local', email: payload.email, avatar: null, pen_name: payload.pen_name ?? payload.display_name ?? 'Local Writer', display_name: payload.display_name ?? null, bio: null, verified: true, followers_count: 0 } as WriterAccount : { ...readerAccount, email: payload.email, username: payload.username ?? 'LocalReader' } as ReaderAccount;
  current.account = account; authToken = 'local-session';
  return Promise.resolve(env({ token: authToken, type: payload.type, account }));
}
export function login(payload: LoginPayload): Promise<ApiEnvelope<AuthResult>> {
  current.authenticated = true; current.type = payload.type;
  current.account = payload.type === 'writer' ? { id: 11, uuid: 'writer-local', email: payload.email, avatar: null, pen_name: 'Local Writer', display_name: 'Local Writer', bio: null, verified: true, followers_count: 0 } : { ...readerAccount, email: payload.email };
  authToken = 'local-session'; return Promise.resolve(env({ token: authToken, type: payload.type, account: current.account }));
}
export function me(): Promise<ApiEnvelope<{ type: AccountType; account: Account }>> { if (!current.authenticated) return Promise.reject(new ApiError(401, 'Not signed in')); return Promise.resolve(env({ type: current.type, account: current.account })); }
export function logout(): Promise<ApiEnvelope<unknown>> { current.authenticated = false; authToken = null; return Promise.resolve(env(null, 'Logged out locally')); }
export function fetchPublicSettings(): Promise<ApiEnvelope<PublicSettings>> { return Promise.resolve(env({ site_name: 'Inkwell Local', site_tagline: 'Read anywhere', comments_enabled: true, monetization_enabled: false, registration_open: true })); }
export function fetchHome(): Promise<ApiEnvelope<HomeData>> { return Promise.resolve(env(home())); }
export function fetchStories(params?: StoryFilters): Promise<ApiEnvelope<StoryListResult>> { const q = (params?.q ?? '').toLowerCase(); const items = storyList.filter(s => !q || s.title.toLowerCase().includes(q) || s.author.toLowerCase().includes(q)); return Promise.resolve(env({ items, meta: { total: items.length, page: params?.page ?? 1, limit: params?.limit ?? 20, pages: 1 } })); }
export function fetchLanguages(): Promise<ApiEnvelope<{ languages: LanguageOption[] }>> { return Promise.resolve(env({ languages: [{ id: 1, name: 'English', code: 'en', story_count: storyList.length }] })); }
export function fetchStoryDetail(uuid: string): Promise<ApiEnvelope<StoryDetailResult>> { const story = storyList.find(s => s.uuid === uuid) ?? storyList[0]; return Promise.resolve(env({ story, bookmarked: !!state.books[uuid], following: false, my_review: null, reviews: [], comments: [], genres: [{ id: 1, uuid: 'cat-1', name: story.genre, slug: story.genre.toLowerCase() }], tags: [], related: storyList.filter(s => s.uuid !== uuid), chapters: chapters(story) })); }
export function fetchChapter(storyUuid: string, number: number): Promise<ApiEnvelope<ChapterResult>> { const story = storyList.find(s => s.uuid === storyUuid) ?? storyList[0]; return Promise.resolve(env({ story, chapter: { ...chapters(story)[0], id: number, chapter_number: number, content: `This is local reading content for chapter ${number}. Everything is available offline in this standalone app.` } })); }
export function toggleFollowWriter(_writerUuid: string): Promise<ApiEnvelope<{ following: boolean }>> { return Promise.resolve(env({ following: true })); }
export function reportStory(_storyUuid: string, _reason: ReportReason, _details: string): Promise<ApiEnvelope<Record<string, never>>> { return Promise.resolve(env({})); }
export function fetchReaderPrefs(): Promise<ApiEnvelope<ReaderPrefs>> { return Promise.resolve(env(state.prefs)); }
export function saveReaderPrefs(payload: Partial<ReaderPrefs>): Promise<ApiEnvelope<ReaderPrefs>> { Object.assign(state.prefs, payload); return Promise.resolve(env(state.prefs)); }
export function fetchLibrary(): Promise<ApiEnvelope<LibraryData>> { const saved = storyList.filter(s => state.books[s.uuid]); return Promise.resolve(env({ reading: state.history.filter(h => h.progress > 0), done: state.history.filter(h => h.progress >= 100), saved, favorites: storyList.filter(s => state.favorites[s.uuid]), chapter_bookmarks: [], lists: state.lists })); }
export function fetchCategories(): Promise<ApiEnvelope<{ categories: Category[] }>> { return Promise.resolve(env({ categories })); }
export function fetchTags(): Promise<ApiEnvelope<{ tags: Tag[] }>> { return Promise.resolve(env({ tags: [{ id: 1, uuid: 'tag-1', name: 'Adventure', slug: 'adventure', usage_count: 5 }] })); }
export function updateProgress(storyUuid: string, payload: { chapter_number: number; position?: number; progress_percent: number; duration_seconds?: number }): Promise<ApiEnvelope<{ progress: number; chapter_number: number }>> { const story = storyList.find(s => s.uuid === storyUuid) ?? storyList[0]; const item = { ...story, progress: payload.progress_percent, chapter_number: payload.chapter_number, chapter_title: '', last_read_at: now() }; state.history = state.history.filter(h => h.uuid !== storyUuid); state.history.unshift(item); return Promise.resolve(env({ progress: payload.progress_percent, chapter_number: payload.chapter_number })); }
export function toggleBookmark(storyUuid: string): Promise<ApiEnvelope<{ bookmarked: boolean }>> { state.books[storyUuid] = !state.books[storyUuid]; return Promise.resolve(env({ bookmarked: state.books[storyUuid] })); }
export function toggleFavorite(storyUuid: string): Promise<ApiEnvelope<{ favorite: boolean }>> { state.favorites[storyUuid] = !state.favorites[storyUuid]; return Promise.resolve(env({ favorite: state.favorites[storyUuid] })); }
export function toggleChapterBookmark(_storyUuid: string, _chapterNumber: number): Promise<ApiEnvelope<{ bookmarked: boolean }>> { return Promise.resolve(env({ bookmarked: true })); }
export function fetchReadingLists(): Promise<ApiEnvelope<{ lists: ReadingList[] }>> { return Promise.resolve(env({ lists: state.lists })); }
export function createReadingList(payload: { name: string; description?: string; visibility?: 'private' | 'public' }): Promise<ApiEnvelope<{ lists: ReadingList[] }>> { state.lists.push({ uuid: `list-${state.lists.length + 1}`, name: payload.name, description: payload.description ?? null, visibility: payload.visibility ?? 'private', item_count: 0 }); return Promise.resolve(env({ lists: state.lists })); }
export function fetchReadingList(uuid: string): Promise<ApiEnvelope<{ list: ReadingListDetail }>> { const list = state.lists.find(l => l.uuid === uuid) ?? state.lists[0]; return Promise.resolve(env({ list: { uuid: list?.uuid ?? uuid, name: list?.name ?? 'Reading list', description: list?.description ?? null, visibility: list?.visibility ?? 'private', stories: [] } })); }
export function deleteReadingList(uuid: string): Promise<ApiEnvelope<{ lists: ReadingList[] }>> { state.lists = state.lists.filter(l => l.uuid !== uuid); return Promise.resolve(env({ lists: state.lists })); }
export function addToReadingList(listUuid: string, _storyUuid: string): Promise<ApiEnvelope<{ list: ReadingListDetail }>> { return fetchReadingList(listUuid); }
export function removeFromReadingList(listUuid: string, _storyUuid: string): Promise<ApiEnvelope<{ list: ReadingListDetail }>> { return fetchReadingList(listUuid); }
export function fetchInterests(): Promise<ApiEnvelope<{ categories: InterestCategory[] }>> { return Promise.resolve(env({ categories: categories.map(c => ({ ...c, selected: c.id === 1 })) })); }
export function saveInterests(categoryIds: number[]): Promise<ApiEnvelope<{ selected: number[] }>> { return Promise.resolve(env({ selected: categoryIds })); }
export function fetchRecommendations(): Promise<ApiEnvelope<{ stories: Story[] }>> { return Promise.resolve(env({ stories: storyList })); }
export function fetchWriterProfile(uuid: string): Promise<ApiEnvelope<WriterProfile>> { return Promise.resolve(env({ writer: { uuid, pen_name: 'Local Writer', display_name: 'Local Writer', avatar: null, bio: 'Writes locally.', website: null, genre_focus: 'Fantasy', verified: true, followers_count: 0, created_at: now() }, stats: { story_count: storyList.length, total_views: 0, avg_rating: 4.7, total_likes: 0 }, stories: storyList })); }
export function submitReview(_storyUuid: string, payload: { rating: number; title?: string; body: string }): Promise<ApiEnvelope<{ story: Story; my_review: Review | null; reviews: Review[] }>> { const review: Review = { uuid: 'review-local', title: payload.title ?? null, body: payload.body, rating: payload.rating, helpful_count: 0, reader_name: 'You', reader_avatar: null, created_at: now() }; return Promise.resolve(env({ story: storyList[0], my_review: review, reviews: [review] })); }
export function postComment(_storyUuid: string, body: string, chapterId?: number | null): Promise<ApiEnvelope<{ comments: Comment[] }>> { const comment: Comment = { uuid: `comment-${Date.now()}`, body, likes: 0, is_pinned: false, chapter_id: chapterId ?? null, reader_name: 'You', reader_avatar: null, created_at: now() }; return Promise.resolve(env({ comments: [comment] })); }
export function fetchCommentThreads(_storyUuid: string): Promise<ApiEnvelope<{ comments: CommentThread[]; eligibility: RatingRule }>> { return Promise.resolve(env({ comments: [], eligibility: { require_reading: false, min_progress: 0, min_chapters: 0, allow_self_review: true } })); }
export function replyToComment(_storyUuid: string, _commentUuid: string, _body: string): Promise<ApiEnvelope<{ comments: CommentThread[] }>> { return Promise.resolve(env({ comments: [] })); }
export function reactToComment(_storyUuid: string, _commentUuid: string, _reaction: 'like' | 'love' | 'insightful'): Promise<ApiEnvelope<{ reaction: string; count: number }>> { return Promise.resolve(env({ reaction: _reaction, count: 1 })); }
export function editComment(_storyUuid: string, _commentUuid: string, _body: string): Promise<ApiEnvelope<{ comments: CommentThread[] }>> { return Promise.resolve(env({ comments: [] })); }
export function deleteComment(_storyUuid: string, _commentUuid: string, _kind: 'comment' | 'reply' = 'comment'): Promise<ApiEnvelope<{ comments: CommentThread[] }>> { return Promise.resolve(env({ comments: [] })); }
export function fetchRatingEligibility(_storyUuid: string): Promise<ApiEnvelope<RatingEligibility>> { return Promise.resolve(env({ can_rate: true, reason: null, rule: { require_reading: false, min_progress: 0, min_chapters: 0, allow_self_review: true }, my_review: null })); }
export function fetchPublicWriter(uuid: string): Promise<ApiEnvelope<PublicProfile>> { return Promise.resolve(env({ type: 'writer', uuid, display_name: 'Local Writer', handle: 'local-writer', avatar: null, bio: 'Local profile.', public_profile: true, member_since: now(), stats: { followers: 0, following: 0 }, stories: storyList, reading_lists: [], reading_history: [] })); }
export function fetchPublicReader(uuid: string): Promise<ApiEnvelope<PublicProfile>> { return Promise.resolve(env({ type: 'reader', uuid, display_name: 'Local Reader', handle: 'local-reader', avatar: null, bio: 'Local profile.', public_profile: true, member_since: now(), stats: { followers: 0, following: 0, books_read: 2, reading_seconds: 3600 }, reading_lists: [], reading_history: [] })); }
export function fetchGamification(): Promise<ApiEnvelope<GamificationSummary>> { return Promise.resolve(env({ today: { minutes_read: 20, chapters_completed: 1, sessions: 1, goal_minutes: 20, goal_chapters: 2, minutes_progress: 100, goal_met: true }, streak: { current_streak: 2, longest_streak: 7, last_active_day: now(), active_today: true }, milestones: [], next_milestone: null, earned_count: 0, goal: state.goal })); }
export function saveReadingGoal(payload: Partial<ReadingGoal>): Promise<ApiEnvelope<{ goal: ReadingGoal; today: TodayProgress }>> { Object.assign(state.goal, payload); return Promise.resolve(env({ goal: state.goal, today: { minutes_read: 0, chapters_completed: 0, sessions: 0, goal_minutes: state.goal.daily_goal_minutes, goal_chapters: state.goal.daily_goal_chapters, minutes_progress: 0, goal_met: false } })); }
export function checkInStreak(): Promise<ApiEnvelope<{ streak: StreakInfo; today: TodayProgress }>> { return Promise.resolve(env({ streak: { current_streak: 2, longest_streak: 7, last_active_day: now(), active_today: true }, today: { minutes_read: 0, chapters_completed: 0, sessions: 0, goal_minutes: state.goal.daily_goal_minutes, goal_chapters: state.goal.daily_goal_chapters, minutes_progress: 0, goal_met: false } })); }
export function fetchCelebration(storyUuid: string): Promise<ApiEnvelope<CompletionCelebration>> { const story = storyList.find(s => s.uuid === storyUuid) ?? storyList[0]; return Promise.resolve(env({ story_uuid: story.uuid, story_title: story.title, chapters: story.chapter_count, minutes: 120, books_completed: 1, streak: 2 })); }
export function fetchChallenges(): Promise<ApiEnvelope<ChallengesResult>> { return Promise.resolve(env({ active: [], all: [] })); }
export function joinChallenge(_uuid: string): Promise<ApiEnvelope<ChallengesResult>> { return fetchChallenges(); }
export function fetchClubs(): Promise<ApiEnvelope<{ clubs: Club[] }>> { return Promise.resolve(env({ clubs: [] })); }
export function fetchClub(uuid: string): Promise<ApiEnvelope<{ club: Club }>> { return Promise.resolve(env({ club: { uuid, name: 'Local Book Club', slug: 'local-book-club', description: 'A local reading club.', cover: null, category_name: 'General', members_count: 1, posts_count: 0, is_featured: false, joined: true, current_story: null, posts: [] } })); }
export function toggleClubJoin(uuid: string): Promise<ApiEnvelope<{ club: Club }>> { return fetchClub(uuid); }
export function postClubMessage(uuid: string, _body: string): Promise<ApiEnvelope<{ club: Club }>> { return fetchClub(uuid); }
export function fetchAccountSettings(): Promise<ApiEnvelope<AccountSettings>> { return Promise.resolve(env(state.settings)); }
export function saveAccountSettings(payload: Partial<AccountSettings>): Promise<ApiEnvelope<AccountSettings>> { Object.assign(state.settings, payload); return Promise.resolve(env(state.settings)); }
export function changePassword(_currentPassword: string, _password: string): Promise<ApiEnvelope<Record<string, never>>> { return Promise.resolve(env({})); }
export function forgotPassword(_email: string): Promise<ApiEnvelope<Record<string, never>>> { return Promise.resolve(env({})); }
export function resetPassword(_token: string, _password: string): Promise<ApiEnvelope<Record<string, never>>> { return Promise.resolve(env({})); }
export function verifyEmail(_token: string): Promise<ApiEnvelope<{ id: number; type: string }>> { return Promise.resolve(env({ id: 1, type: current.type })); }
export function resendVerification(): Promise<ApiEnvelope<Record<string, never>>> { return Promise.resolve(env({})); }
export function deactivateAccount(): Promise<ApiEnvelope<Record<string, never>>> { return Promise.resolve(env({})); }
export function requestAccountDeletion(): Promise<ApiEnvelope<Record<string, never>>> { return Promise.resolve(env({})); }
export function fetchBlockedUsers(): Promise<ApiEnvelope<BlockedUser[]>> { return Promise.resolve(env([])); }
export function blockUser(type: 'reader' | 'writer', id: number): Promise<ApiEnvelope<BlockedUser[]>> { return Promise.resolve(env([{ uuid: `blocked-${id}`, name: 'Blocked user', avatar: null, type, target_id: id }])); }
export function unblockUser(_type: 'reader' | 'writer', _id: number): Promise<ApiEnvelope<BlockedUser[]>> { return Promise.resolve(env([])); }
export function fetchProfileStats(): Promise<ApiEnvelope<ReaderStats>> { return Promise.resolve(env({ books_read: 2, reading_seconds: 3600, day_streak: 2, words_read: 5000, followers_count: 0, following_count: 0 })); }
export function fetchProfileBadges(): Promise<ApiEnvelope<Badge[]>> { return Promise.resolve(env([{ id: 1, uuid: 'badge-1', name: 'First Chapter', slug: 'first-chapter', description: 'Started reading.', icon: 'â˜…', rarity: 'common', earned: true }])); }
export function updateProfile(payload: { username?: string; bio?: string; avatar?: string }): Promise<ApiEnvelope<Account>> { if ('username' in current.account) current.account.username = payload.username ?? current.account.username; current.account.bio = payload.bio ?? current.account.bio; current.account.avatar = payload.avatar ?? current.account.avatar; return Promise.resolve(env(current.account)); }
export function uploadAvatar(imageDataUri: string): Promise<ApiEnvelope<Account>> { current.account.avatar = imageDataUri; return Promise.resolve(env(current.account)); }
export function fetchHistory(): Promise<ApiEnvelope<HistoryItem[]>> { return Promise.resolve(env(state.history)); }
export function fetchNotifications(): Promise<ApiEnvelope<AppNotification[]>> { return Promise.resolve(env([])); }
export function markNotificationsRead(_ids?: string[]): Promise<ApiEnvelope<{ updated: number }>> { return Promise.resolve(env({ updated: 0 })); }
export function fetchHealth(): Promise<ApiEnvelope<HealthData>> { return Promise.resolve(env({ app: 'Inkwell Local', status: 'ok', framework: 'local', php: 'n/a', database: 'local', time: now() })); }

