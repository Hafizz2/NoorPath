/** Shapes of the API's content packages and learner state (docs/api-mobile.md). */

export type MediaKind = 'image' | 'audio' | 'video' | 'file';

export type MediaItem = {
  ref: string;
  url: string;
  kind: MediaKind;
  bytes: number;
  md5: string;
  level_id: number | null;
};

export type PackageEntry = {
  id: string;
  kind: 'core' | 'search' | 'path';
  title: string;
  order: number;
  checksum: string;
  bytes: number;
  url: string;
  media: Record<MediaKind, { count: number; bytes: number }>;
};

export type Manifest = {
  format: number;
  version: string;
  locale: string;
  generated_at: string;
  first_unit: { package: string; level_id: number } | null;
  packages: PackageEntry[];
};

export type Block = { type: string; [field: string]: any };

export type LessonSummary = {
  id: number;
  slug: string;
  title: string;
  summary: string | null;
  cover_image_url: string | null;
  status: string;
  node_type?: string | null;
  points: number;
  has_quiz: boolean | null;
};

export type Level = { id: number; slug: string; title: string; order: number; lessons: LessonSummary[] };

export type PathData = {
  id: number;
  slug: string;
  title: string;
  description: string | null;
  cover_image_url: string | null;
  icon: string | null;
  color: string | null;
  order: number;
  levels: Level[];
  next_path: { id: number; title: string; cover_image_url: string | null } | null;
};

export type QuestionType = 'choice' | 'true_false' | 'image_choice' | 'order' | 'match';

export type Question = {
  id: number;
  type: QuestionType;
  question: string;
  /** choice: answers; order: items in the right order; match: [left, right] pairs. */
  options: any[];
  option_images: string[];
  image_url: string | null;
  audio_url: string | null;
  note_text: string | null;
  note_citation: string | null;
  points: number;
  correct_index: number;
  explanation: string | null;
};

export type Lesson = {
  id: number;
  slug: string;
  title: string;
  summary: string | null;
  cover_image_url: string | null;
  content: Block[];
  status: string;
  points: number;
  level: { id: number; slug: string; title: string; path: { id: number; slug: string; title: string } };
  position_in_path: number | null;
  next_lesson: { id: number; title: string } | null;
  quiz: { id: number; pass_percent: number; questions: Question[] } | null;
};

export type Guide = {
  id: number;
  slug: string;
  title: string;
  summary: string | null;
  category: string;
  category_label: string;
  cover_image_url: string | null;
  step_count: number;
  is_featured: boolean;
  content: Block[];
};

export type ChecklistItem = {
  id: number;
  slug: string;
  type: 'prayer' | 'habit' | string;
  icon: string | null;
  is_custom: boolean;
  title: string;
  description: string | null;
  points: number;
  lesson?: { id: number; title: string } | null;
  read_url: string | null;
};

/** "Today's reminder" on Home (server: AppSupportDailyReminders). */
export type DailyReminder = { lesson_id: number; path_id: number; path_title: string; title: string; text: string; action: string | null };

export type Badge = { id: number; slug: string; name: string; description: string | null; icon: string | null };

export type SearchDoc = { k: 'lesson' | 'guide' | 'task'; id: number; title: string; sub?: string; url: string; s: [number | null, string][] };
export type SearchIndex = { version: number; synonyms: string[][]; docs: SearchDoc[] };

export type UserSummary = { id: number; name: string; muslim_since: string | null; born_muslim?: boolean };

export type Post = {
  id: number;
  title: string | null;
  body: string;
  tag: string | null;
  image: string | null;
  status: 'pending' | 'approved' | 'rejected' | string;
  user?: UserSummary;
  likes_count?: number;
  comments_count?: number;
  liked_by_me?: boolean;
  comments?: Comment[];
  created_at: string;
};

export type Comment = { id: number; post_id: number; body: string; user?: UserSummary; created_at: string };

export type ServerUser = {
  id: number;
  name: string;
  email: string;
  email_verified: boolean;
  phone: string | null;
  city_id: number | null;
  /** In the language of the last sync; for a city typed under "Other" that the app's list doesn't have yet. */
  city_name?: string | null;
  muslim_since: string | null;
  born_muslim?: boolean;
  locale: string;
  role: string;
  profile_complete: boolean;
};

export type Stats = {
  points_total: number;
  gems_total: number;
  current_streak_days: number;
  longest_streak_days: number;
  last_activity_date: string | null;
};

/** A gift or a message from the team (the inbox). */
export type Notice = { id: string; kind: 'gift' | 'message' | 'badge'; icon?: string | null; title: string; body: string; gems?: number; points?: number; url?: string | null; read: boolean; created_at: string };

/** A pop-up message shown once, until the learner taps OK. */
export type Popup = { id: number; title: string; body: string; button_label: string | null; image_url: string | null; link_url: string | null };

export type LearnerState = {
  user: ServerUser;
  features?: { mentors?: boolean; chat?: boolean };
  notices?: Notice[];
  popups?: Popup[];
  stats: Stats;
  progress: { lesson_id: number; completed_at: string | null; quiz_score_percent: number | null; quiz_passed: boolean; quiz_answers?: Record<string, unknown> | null }[];
  checklist_logs: { item_id: number; date: string }[];
  habits: ChecklistItem[];
  badges: { earned: { id: number; earned_at: string }[]; total: number };
  my_posts: Post[];
  my_comments: Comment[];
  blocked_user_ids: number[];
  server_time: string;
  today: string;
  timezone: string;
};
