import { Pressable, View } from 'react-native';
import { Text } from '../../theme/Text';

import { makeStyles } from '../../theme/ThemeContext';
import { RADIUS, TYPE } from '../../theme/tokens';

type Props = {
  totalSlots: number;
  takenSlots: ReadonlySet<number>;
  selected: number | null;
  onSelect: (slot: number) => void;
};

/**
 * Every slot in the tournament as a numbered box: taken ones are dimmed and cannot be
 * pressed, the player's own pick is highlighted, everything else is free to choose.
 */
export function SlotPicker({ totalSlots, takenSlots, selected, onSelect }: Props) {
  const styles = useStyles();
  const slots = Array.from({ length: totalSlots }, (_, index) => index + 1);

  return (
    <View style={styles.grid} accessibilityRole="radiogroup">
      {slots.map((slot) => {
        const taken = takenSlots.has(slot);
        const isSelected = selected === slot;

        return (
          <Pressable
            key={slot}
            disabled={taken}
            onPress={() => onSelect(slot)}
            style={({ pressed }) => [styles.cell, taken && styles.cellTaken, isSelected && styles.cellSelected, pressed && !taken && !isSelected && styles.cellPressed]}
            accessibilityRole="radio"
            aria-checked={isSelected}
            aria-disabled={taken}
            accessibilityLabel={taken ? `Slot ${slot}, already taken` : `Slot ${slot}`}
          >
            <Text style={[styles.cellText, taken && styles.cellTextTaken, isSelected && styles.cellTextSelected]}>{slot}</Text>
          </Pressable>
        );
      })}
    </View>
  );
}

const CELL = 38;

const useStyles = makeStyles(({ colors: c }) => ({
  grid: { flexDirection: 'row', flexWrap: 'wrap', gap: 6 },
  cell: { width: CELL, height: CELL, borderRadius: RADIUS.sm, alignItems: 'center', justifyContent: 'center', backgroundColor: c.surface2, borderWidth: 1, borderColor: c.border },
  cellTaken: { opacity: 0.4 },
  cellPressed: { backgroundColor: c.surface3 },
  cellSelected: { backgroundColor: c.brand, borderColor: c.brand },
  cellText: { ...TYPE.bodyStrong, fontSize: 13, color: c.fg },
  cellTextTaken: { color: c.fg3 },
  cellTextSelected: { color: c.brandText },
}));
