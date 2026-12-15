import { useCallback, useEffect, useState } from 'react';
import { Image, RefreshControl, ScrollView, useWindowDimensions, View } from 'react-native';
import { Text } from '../src/theme/Text';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import { fetchProfileImages, selectProfileImage } from '../src/api/profileImages';
import { useAuth } from '../src/auth/AuthContext';
import { AmbientGlow } from '../src/components/AmbientGlow';
import { PressableScale } from '../src/components/interaction/PressableScale';
import { ErrorState, Skeleton } from '../src/components/states/States';
import { UnlockProfileImageDialog } from '../src/components/UnlockProfileImageDialog';
import { Icon } from '../src/theme/icons';
import { makeStyles, useTheme } from '../src/theme/ThemeContext';
import { MAX_CONTENT_WIDTH, RADIUS, SPACE, TYPE } from '../src/theme/tokens';
import type { ProfileImageItem } from '../src/types';
import { formatCoins } from '../src/utils/coins';

const COLUMNS = 3;
const GAP = SPACE.sm;

/**
 * The admin-curated gallery of profile pictures: free ones and coin-priced ones a player
 * unlocks once and keeps. Tapping an owned picture sets it as the avatar immediately;
 * tapping a locked one opens the confirm-then-buy dialog.
 */
export default function ProfileImagesScreen() {
  const styles = useStyles();
  const { colors } = useTheme();
  const { user, setUser } = useAuth();
  const insets = useSafeAreaInsets();
  const { width } = useWindowDimensions();
  const contentWidth = Math.min(width, MAX_CONTENT_WIDTH) - SPACE.md * 2;
  const cellSize = (contentWidth - GAP * (COLUMNS - 1)) / COLUMNS;

  const [images, setImages] = useState<ProfileImageItem[] | null>(null);
  const [loadFailed, setLoadFailed] = useState(false);
  const [refreshing, setRefreshing] = useState(false);
  const [selectingId, setSelectingId] = useState<number | null>(null);
  const [unlockTarget, setUnlockTarget] = useState<ProfileImageItem | null>(null);

  const load = useCallback(async () => {
    try {
      const response = await fetchProfileImages();
      setImages(response.data);
      setLoadFailed(false);
    } catch {
      setLoadFailed(true);
    }
  }, []);

  useEffect(() => {
    void load();
  }, [load]);

  function applyChange(updated: ProfileImageItem) {
    setImages((previous) => previous?.map((item) => (item.id === updated.id ? updated : item)) ?? previous);
  }

  async function selectImage(image: ProfileImageItem) {
    if (selectingId !== null) return;
    setSelectingId(image.id);
    try {
      const response = await selectProfileImage(image.id);
      setUser(response.data);
      setImages((previous) => previous?.map((item) => ({ ...item, selected: item.id === image.id })) ?? previous);
    } catch {
      // Leave the grid as it was; the player can try again.
    } finally {
      setSelectingId(null);
    }
  }

  function onPressImage(image: ProfileImageItem) {
    if (image.unlocked) {
      void selectImage(image);
    } else {
      setUnlockTarget(image);
    }
  }

  return (
    <View style={styles.screen}>
      <AmbientGlow />
      <ScrollView
        contentContainerStyle={[styles.content, { paddingBottom: insets.bottom + SPACE.xxl }]}
        refreshControl={
          <RefreshControl
            tintColor={colors.brandText}
            colors={[colors.brand]}
            progressBackgroundColor={colors.surface3}
            refreshing={refreshing}
            onRefresh={async () => {
              setRefreshing(true);
              await load();
              setRefreshing(false);
            }}
          />
        }
      >
        <View style={[styles.column, { width: contentWidth }]}>
          <Text style={styles.intro}>Pick a picture instead of uploading your own. Coin-priced ones are yours to keep once unlocked.</Text>

          {!images && loadFailed ? (
            <ErrorState compact title="Couldn't load profile pictures" onRetry={() => load()} />
          ) : !images ? (
            <View style={styles.grid}>
              {Array.from({ length: 6 }).map((_, index) => (
                <Skeleton key={index} width={cellSize} height={cellSize} radius={cellSize / 2} />
              ))}
            </View>
          ) : (
            <View style={styles.grid}>
              {images.map((image) => {
                const isCurrent = Boolean(user?.avatar_url) && image.selected;
                const busy = selectingId === image.id;

                return (
                  <PressableScale
                    key={image.id}
                    onPress={() => onPressImage(image)}
                    disabled={busy}
                    layoutStyle={[styles.cell, { width: cellSize, height: cellSize }]}
                    accessibilityRole="button"
                    accessibilityLabel={image.unlocked ? (isCurrent ? 'Your current profile picture' : 'Use this profile picture') : `Unlock for ${formatCoins(image.price_coins ?? 0)} coins`}
                  >
                    <View style={[styles.avatarWrap, { borderColor: isCurrent ? colors.brand : colors.border }]}>
                      {image.image_url ? (
                        <Image source={{ uri: image.image_url }} style={styles.avatarImage} />
                      ) : (
                        <View style={[styles.avatarImage, styles.avatarFallback]}>
                          <Icon name="image" size={22} color={colors.fg3} />
                        </View>
                      )}
                      {!image.unlocked ? (
                        <View style={styles.priceBadge}>
                          <Icon name="lock" size={11} color={colors.onBrand} />
                          <Text style={styles.priceBadgeText} numberOfLines={1}>
                            {formatCoins(image.price_coins ?? 0)}
                          </Text>
                        </View>
                      ) : isCurrent ? (
                        <View style={styles.checkBadge}>
                          <Icon name="check" size={13} color={colors.onBrand} />
                        </View>
                      ) : null}
                    </View>
                  </PressableScale>
                );
              })}
            </View>
          )}
        </View>
      </ScrollView>

      <UnlockProfileImageDialog image={unlockTarget} visible={unlockTarget !== null} onClose={() => setUnlockTarget(null)} onUnlocked={applyChange} />
    </View>
  );
}

const useStyles = makeStyles(({ colors: c }) => ({
  screen: { flex: 1 },
  content: { flexGrow: 1, alignItems: 'center', paddingTop: SPACE.md },
  column: { gap: SPACE.lg },
  intro: { ...TYPE.body, color: c.fg2 },
  grid: { flexDirection: 'row', flexWrap: 'wrap', gap: GAP },
  cell: { alignItems: 'center', justifyContent: 'center' },
  avatarWrap: { flex: 1, width: '100%', borderRadius: 999, borderWidth: 2, overflow: 'hidden', backgroundColor: c.surface2 },
  avatarImage: { width: '100%', height: '100%' },
  avatarFallback: { alignItems: 'center', justifyContent: 'center' },
  priceBadge: {
    position: 'absolute',
    bottom: 2,
    left: 2,
    right: 2,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 3,
    backgroundColor: c.brand,
    borderRadius: RADIUS.sm,
    paddingVertical: 2,
  },
  priceBadgeText: { fontSize: 10, fontWeight: '700', color: c.onBrand },
  checkBadge: {
    position: 'absolute',
    bottom: 2,
    right: 2,
    width: 20,
    height: 20,
    borderRadius: 10,
    alignItems: 'center',
    justifyContent: 'center',
    backgroundColor: c.brand,
  },
}));
