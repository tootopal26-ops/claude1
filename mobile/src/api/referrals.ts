import { apiRequest } from './client';

export type ReferralMe = {
  enabled: boolean;
  referral_code: string;
  /** Friends who joined and made their first deposit — their reward (and yours) released. */
  successful_referrals: number;
  /** Friends who joined with this code but haven't made their first deposit yet — both
   *  rewards stay locked until they do. */
  pending_referrals: number;
  total_coins_earned: string;
  /** The live admin-configured amount the REFERRER earns per successful referral —
   *  decimal string, never computed on-device. */
  referrer_reward: string;
  /** The live admin-configured amount the NEW PLAYER receives for using a code. */
  new_player_reward: string;
};

export type ReferralHistoryItem = {
  id: number;
  referred_username: string | null;
  referrer_reward: string;
  /** 'pending' until the referred player's first deposit releases both rewards. */
  status: 'pending' | 'completed' | 'failed';
  created_at: string;
};

export function fetchReferralMe() {
  return apiRequest<{ data: ReferralMe }>('/referrals/me');
}

export function fetchReferralHistory() {
  return apiRequest<{ data: ReferralHistoryItem[] }>('/referrals/history');
}
