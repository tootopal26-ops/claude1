import { View } from 'react-native';
import { Text } from '../../theme/Text';

import { useUnreadCount } from '../../notifications/useUnreadCount';
import { Artwork, ARTWORK_SIZE } from '../../theme/artwork';
import { PRESS_SCALE } from '../../theme/motion';
import { makeStyles } from '../../theme/ThemeContext';
import { RADIUS, SIZE, SPACE, TYPE } from '../../theme/tokens';
import { pushOnce } from '../../utils/navigation';
import { Avatar } from '../avatar/Avatar';
import { PressableScale } from '../interaction/PressableScale';
import { UnreadDot } from '../visual/UnreadDot';
import { WalletPill } from '../wallet/WalletPill';

/**
 * Top of Home, left to right: the player's avatar in its green ring, "Welcome Back" over
 * the username, then the wallet tile and the notifications button with the supplied yellow
 * bell. The red dot is the server's unread count, fetched each time Home is shown; a failed
 * fetch keeps the last known state rather than inventing one.
 */
export function HomeHeader({ username, avatarUrl }: { username: string; avatarUrl?: string | null }) {
  const styles = useStyles();
  const unread = useUnreadCount();

  return (
    <View style={styles.row}>
      <Avatar username={username} uri={avatarUrl} size={SIZE.avatarHeader} ring="home" pulse />
      <View style={styles.text}>
        <Text style={styles.welcome} numberOfLines={1}>
          Welcome Back
        </Text>
        <Text style={styles.username} numberOfLines={1} accessibilityRole="header">
          {username}
        </Text>
      </View>
      <WalletPill />
      <PressableScale
        onPress={() => pushOnce('/notifications')}
        accessibilityRole="button"
        accessibilityLabel={unread > 0 ? `Notifications, ${unread} unread` : 'Notifications'}
        scaleTo={PRESS_SCALE.icon}
        hitSlop={4}
      >
        <View style={styles.bell}>
          <Artwork name="bell" size={ARTWORK_SIZE.headerBell} />
          {unread > 0 ? <UnreadDot style={styles.dot} /> : null}
        </View>
      </PressableScale>
    </View>
  );
}

const useStyles = makeStyles(({ colors: c }) => ({
  row: { flexDirection: 'row', alignItems: 'center', gap: SPACE.xs, minHeight: SIZE.touch + 12 },
  // A little extra room between the avatar and the greeting than between the controls.
  text: { flex: 1, minWidth: 0, marginLeft: SPACE.xxs },
  welcome: { ...TYPE.meta, color: c.fg3 },
  username: { ...TYPE.section, color: c.fg },
  // A rounded square, the same height as the wallet tile.
  bell: {
    width: SIZE.headerControl,
    height: SIZE.headerControl,
    borderRadius: RADIUS.md,
    backgroundColor: c.surface2,
    borderWidth: 1,
    borderColor: c.borderStrong,
    alignItems: 'center',
    justifyContent: 'center',
  },
  dot: { top: 6, right: 6 },
}));
