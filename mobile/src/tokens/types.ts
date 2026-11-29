export type TokenBalance = {
  balance: number;
};

export type ExchangeTier = {
  index: number;
  tokens: number;
  coins: string;
  bonus_percent: string;
};

export type ExchangeHistoryItem = {
  id: number;
  tier_index: number;
  tokens_required: number;
  coins_received: string;
  bonus_percent: string;
  status: 'credited' | 'failed';
  failure_reason: string | null;
  created_at: string;
};
