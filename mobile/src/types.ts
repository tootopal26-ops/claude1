export type User = {
  id: number;
  username: string;
  mobile: string;
  email?: string | null;
  state?: string | null;
  /** Null until the player has uploaded a profile picture. */
  avatar_url?: string | null;
  member_since?: string | null;
};

export type Game = {
  id: number;
  title: string;
  description: string | null;
  image_url: string | null;
  thumbnail_url: string | null;
  display_order: number;
  /** This game's tournaments that are upcoming (not players, not all tournaments). */
  upcoming_tournaments_count: number;
};

/** The three tournament tabs; Completed also holds cancelled tournaments. */
export type TournamentTab = 'upcoming' | 'ongoing' | 'completed';

export type Tournament = {
  id: number;
  game_id: number;
  title: string;
  description: string | null;
  rules: string | null;
  mode: 'solo' | 'duo' | 'squad';
  required_player_count: number;
  entry_fee: string;
  per_kill_reward: string;
  prize_pool: string;
  total_slots: number;
  joined_slots: number;
  scheduled_start_at: string;
  status: 'upcoming' | 'ongoing' | 'completed' | 'cancelled';
  /** Only set once status is 'cancelled'. */
  cancellation_reason?: string | null;
  join_closes_at?: string;
  /** The server's view: upcoming, before the join cut-off, credentials not out, a slot free. */
  joining_open?: boolean;
  credentials_released: boolean;
  already_joined: boolean;
  /** Free tournaments only: rewarded-ad tickets needed before joining (0 = none). */
  ad_tickets_required?: number;
  /** This player's verified tickets for it (null when signed out or none are required). */
  ad_tickets_earned?: number | null;
  game?: { id: number; title: string; image_url: string | null; thumbnail_url: string | null };
  my_result: { rank: number; kills: number; prize_awarded: string } | null;
};

export type TournamentEntryPlayer = {
  slot_number: number;
  in_game_name: string;
  uid: string | null;
};

export type TournamentEntry = {
  id: number;
  tournament_id: number;
  /** Null only for an entry booked before slot selection existed. */
  slot_number: number | null;
  entry_fee_paid: string;
  players: TournamentEntryPlayer[];
};

/** One joined team/player, as listed on the tournament's "Joined players" view. */
export type TournamentParticipant = {
  slot_number: number;
  username: string;
  players: { slot_number: number; in_game_name: string }[];
};

export type TournamentCredentials = {
  room_id: string;
  room_password: string;
  released_at: string;
};

export type DepositOrder = {
  id: number;
  amount: string;
  status: 'pending' | 'success' | 'failed' | 'expired';
  payment_url: string | null;
  utr: string | null;
  /** Decimal string if a first-deposit bonus was credited alongside this deposit, else null. */
  deposit_bonus_awarded: string | null;
  created_at: string;
};

export type LeaderboardEntry = {
  rank: number;
  user_id: number;
  username: string;
  /** Total prize winnings in the period (the ranking key). */
  score: string;
  /** Coins this rank pays for the period (frozen once finalized); null when the rank has no prize. */
  prize: number | null;
  total_kills: number;
  tournaments_played: number;
};

export type Leaderboard = {
  type: 'daily' | 'weekly' | 'monthly';
  period_start: string;
  period_end: string;
  status: 'provisional' | 'finalized';
  entries: LeaderboardEntry[];
  my_entry: LeaderboardEntry | null;
  prizes_final: boolean;
};

export type WithdrawalRequest = {
  id: number;
  amount: string;
  upi_id: string;
  status: 'pending' | 'approved' | 'processing' | 'paid' | 'rejected' | 'failed';
  rejection_reason: string | null;
  failure_reason: string | null;
  settlement_reference: string | null;
  /** When the payout was marked paid (null until then). */
  settled_at?: string | null;
  created_at: string;
};

export type AppNotification = {
  id: number;
  title: string;
  body: string;
  data: { deep_link?: string; tournament_id?: string } & Record<string, unknown>;
  read: boolean;
  created_at: string;
};

export type Wallet = {
  deposit_balance: string;
  eligible_winnings_balance: string;
  total_balance: string;
  withdrawable_balance: string;
};

export type WalletLedgerEntry = {
  id: number;
  type: string;
  balance: 'deposit' | 'winnings';
  amount: string;
  balance_after: string;
  reason: string | null;
  created_at: string;
};

export type LegalDocument = {
  id: number;
  type: 'terms_and_conditions' | 'privacy_policy';
  version: number;
  title: string;
  content: string;
  published_at: string;
};

export type LeaderboardBanner = {
  id: number;
  title: string | null;
  /** An in-app path (e.g. /tournaments?status=upcoming) or an https address; null when not a link. */
  link_url: string | null;
  image_url: string | null;
  thumbnail_url: string | null;
  display_order: number;
};

export type AppIntroSlide = {
  id: number;
  title: string;
  subtitle: string | null;
  image_url: string | null;
  display_order: number;
};

export type ProfileImageItem = {
  id: number;
  image_url: string | null;
  /** Coins to unlock, from the backend; null while this picture is free. */
  price_coins: number | null;
  paid: boolean;
  /** True when the picture is free or this player has already unlocked it. */
  unlocked: boolean;
  /** True when this picture is the player's avatar right now. */
  selected: boolean;
};

export type ProfileImageUnlockResult = {
  message: string;
  data: { image: ProfileImageItem; charged: string; already_unlocked: boolean; balance: Wallet };
};

export type RedeemResult =
  | { message: string; error?: undefined; data: { coins: number; balance: Wallet } }
  /** HTTP 202: a valid code whose campaign needs one rewarded ad first; nothing is credited yet. */
  | { message: string; error: 'ad_required'; data: { coins: number; claim: { token: string; dynamic_user_id: string; placement: string } } };

export type SectionStatus = {
  key: string;
  title: string;
  description: string;
  /** Icon name from the shared icon set; unknown names fall back to a default. */
  icon: string;
  /** Paid unlocking is on for this section. */
  paid: boolean;
  /** Coins to unlock, from the backend; null while the section is free. */
  price: number | null;
  /** True when the section is free or this player has already unlocked it. */
  unlocked: boolean;
  unlocked_at: string | null;
};

export type SectionUnlockResult = {
  message: string;
  data: { section: SectionStatus; charged: string; already_unlocked: boolean; balance: Wallet };
};

export type TournamentResultRow = {
  /** Null when the Result Maker left position blank for this player. */
  rank: number | null;
  user_id: number;
  username: string;
  players: { slot_number: number; in_game_name: string }[];
  kills: number;
  prize_awarded: string;
};

export type TournamentResults = {
  tournament_id: number;
  status: Tournament['status'];
  published: boolean;
  results: TournamentResultRow[];
  /** An announcement the Result Maker wrote with the result, or null when none was entered. */
  notice: string | null;
};

export type ProfileStats = {
  total_earnings: string;
  matches: number;
  deposits_total: string;
  deposits_count: number;
};

export type Session = {
  id: number;
  device_name: string | null;
  last_used_at: string | null;
  created_at: string;
  is_current: boolean;
};
