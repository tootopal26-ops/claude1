import { useLocalSearchParams } from 'expo-router';

import { parseTab, TournamentListView } from '../src/components/tournament/TournamentListView';

/**
 * Every tournament, whether or not the player has joined (opened from banner links, on the
 * tab they ask for — Upcoming by default). The Home status cards do NOT come here: they open
 * the player's own joined list (app/matches.tsx).
 */
export default function TournamentsScreen() {
  const { status } = useLocalSearchParams<{ status?: string }>();

  return <TournamentListView initialTab={parseTab(status)} />;
}
