import { useEffect, useState } from 'react';
import { View } from 'react-native';
import { Text } from '../../theme/Text';

import { fetchTournamentEntries } from '../../api/games';
import { glassPanel } from '../../theme/glass';
import { makeStyles } from '../../theme/ThemeContext';
import { RADIUS, SPACE, TYPE } from '../../theme/tokens';
import type { Tournament, TournamentParticipant } from '../../types';
import { useRetained } from '../../utils/useRetained';
import { EmptyState, ErrorState, Skeleton } from '../states/States';
import { Sheet } from '../sheet/Sheet';

type LoadState = 'loading' | 'ready' | 'error';

/** Everyone who has joined this tournament so far, by slot — the teams/players a new
 *  entrant will be playing against, read fresh every time the sheet opens. */
export function ParticipantsSheet({ tournament, onClose }: { tournament: Tournament | null; onClose: () => void }) {
  const styles = useStyles();
  const shown = useRetained(tournament);
  const [state, setState] = useState<LoadState>('loading');
  const [participants, setParticipants] = useState<TournamentParticipant[]>([]);

  const load = async (id: number) => {
    setState('loading');
    try {
      const response = await fetchTournamentEntries(id);
      setParticipants(response.data);
      setState('ready');
    } catch {
      setState('error');
    }
  };

  useEffect(() => {
    if (tournament) void load(tournament.id);
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [tournament?.id]);

  return (
    <Sheet visible={tournament !== null} onClose={onClose} title="Joined players" subtitle={shown?.title} variant="bottom">
      {state === 'loading' ? (
        <View style={styles.skeletons}>
          <Skeleton height={56} radius={RADIUS.md} />
          <Skeleton height={56} radius={RADIUS.md} />
          <Skeleton height={56} radius={RADIUS.md} />
        </View>
      ) : state === 'error' ? (
        <ErrorState compact onRetry={() => shown && void load(shown.id)} />
      ) : participants.length === 0 ? (
        <EmptyState compact icon="tournaments" title="No one has joined yet" message="Be the first — their slot will show up here once they do." />
      ) : (
        <View style={styles.list}>
          {participants.map((participant) => (
            <View key={participant.slot_number} style={styles.row}>
              <View style={styles.slotBadge}>
                <Text style={styles.slotBadgeText}>{participant.slot_number}</Text>
              </View>
              <View style={styles.rowText}>
                <Text style={styles.username} numberOfLines={1}>
                  {participant.username}
                </Text>
                <Text style={styles.players} numberOfLines={1}>
                  {participant.players.map((player) => player.in_game_name).join(', ')}
                </Text>
              </View>
            </View>
          ))}
        </View>
      )}
    </Sheet>
  );
}

const useStyles = makeStyles(({ colors: c }) => ({
  skeletons: { gap: SPACE.xs },
  list: { gap: SPACE.xs },
  row: { ...glassPanel(c), flexDirection: 'row', alignItems: 'center', gap: SPACE.sm, borderRadius: RADIUS.md, padding: SPACE.sm },
  slotBadge: { width: 36, height: 36, borderRadius: RADIUS.pill, backgroundColor: c.surface3, borderWidth: 1, borderColor: c.border, alignItems: 'center', justifyContent: 'center' },
  slotBadgeText: { ...TYPE.bodyStrong, fontSize: 13, color: c.fg },
  rowText: { flex: 1, minWidth: 0, gap: 2 },
  username: { ...TYPE.bodyStrong, color: c.fg },
  players: { ...TYPE.meta, color: c.fg3 },
}));
