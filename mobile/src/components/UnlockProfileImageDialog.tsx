import { useEffect, useRef, useState } from 'react';
import { Image, View } from 'react-native';
import { Text } from '../theme/Text';

import { ApiError } from '../api/client';
import { selectProfileImage, unlockProfileImage } from '../api/profileImages';
import { useAuth } from '../auth/AuthContext';
import { makeStyles } from '../theme/ThemeContext';
import { RADIUS, SPACE, TYPE } from '../theme/tokens';
import type { ProfileImageItem, Wallet } from '../types';
import { formatCoins } from '../utils/coins';
import { openAppLink } from '../utils/links';
import { useWallet } from '../wallet/WalletContext';
import { Button } from './Button';
import { CoinAmount } from './CoinAmount';
import { Notice } from './Notice';
import { Sheet } from './sheet/Sheet';

type Props = {
  image: ProfileImageItem | null;
  visible: boolean;
  onClose: () => void;
  /** Called once the server confirms the purchase, so the caller's list can mark it unlocked. */
  onUnlocked: (image: ProfileImageItem) => void;
};

type State =
  | { phase: 'confirm'; notice: { tone: 'warning' | 'danger'; text: string } | null }
  | { phase: 'submitting' }
  | { phase: 'insufficient'; required: string; available: string }
  | { phase: 'not_for_sale' }
  | { phase: 'done'; charged: string; already: boolean; balance: Wallet };

const CONFIRM: State = { phase: 'confirm', notice: null };

/**
 * Confirms and performs a profile picture purchase — the same confirm-then-buy flow as
 * UnlockSectionDialog. Nothing is spent until the player presses the confirm button, and a
 * second tap while a request is running is ignored.
 */
export function UnlockProfileImageDialog({ image, visible, onClose, onUnlocked }: Props) {
  const styles = useStyles();
  const { setUser } = useAuth();
  const { wallet, refresh: refreshWallet } = useWallet();
  const [state, setState] = useState<State>(CONFIRM);
  const [price, setPrice] = useState<number | null>(image?.price_coins ?? null);
  const [selecting, setSelecting] = useState(false);
  const busy = useRef(false);

  // Each time the dialog opens: start from the confirmation with the backend's current price
  // and a fresh balance to show beside it.
  useEffect(() => {
    if (!visible) return;
    setState(CONFIRM);
    setPrice(image?.price_coins ?? null);
    setSelecting(false);
    refreshWallet();
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [visible, image?.id]);

  const submitting = state.phase === 'submitting';

  function close() {
    if (submitting || selecting) return;
    onClose();
  }

  async function submit() {
    if (!image || price === null || busy.current) return;
    busy.current = true;
    setState({ phase: 'submitting' });

    try {
      const response = await unlockProfileImage(image.id, price);
      onUnlocked(response.data.image);
      void refreshWallet({ force: true });
      setState({ phase: 'done', charged: response.data.charged, already: response.data.already_unlocked, balance: response.data.balance });
    } catch (error) {
      if (error instanceof ApiError) {
        handleRefusal(error);
      } else {
        setState({
          phase: 'confirm',
          notice: {
            tone: 'warning',
            text: "We couldn't confirm whether the purchase went through. You are only ever charged once — check your balance, then try again.",
          },
        });
      }
    } finally {
      busy.current = false;
    }
  }

  function handleRefusal(error: ApiError) {
    switch (error.code) {
      case 'insufficient_balance':
        void refreshWallet({ force: true });
        setState({
          phase: 'insufficient',
          required: String(error.details?.required ?? price ?? ''),
          available: String(error.details?.available ?? wallet?.total_balance ?? ''),
        });
        return;
      case 'price_changed': {
        const next = Number(error.details?.price);
        if (Number.isFinite(next) && next > 0) setPrice(next);
        setState({
          phase: 'confirm',
          notice: { tone: 'warning', text: `The price changed${Number.isFinite(next) ? ` to ${formatCoins(next)} coins` : ''}. Review it and confirm again.` },
        });
        return;
      }
      case 'not_for_sale':
        setState({ phase: 'not_for_sale' });
        return;
      default:
        setState({ phase: 'confirm', notice: { tone: 'danger', text: error.message } });
    }
  }

  async function selectImage() {
    if (!image || selecting) return;
    setSelecting(true);
    try {
      const response = await selectProfileImage(image.id);
      setUser(response.data);
      onClose();
    } catch {
      // The purchase still stands either way; the player can pick it again from the gallery.
    } finally {
      setSelecting(false);
    }
  }

  function go(path: string) {
    onClose();
    openAppLink(path);
  }

  if (!image) return null;

  const label = price === null ? 'Unlock' : `Unlock · ${formatCoins(price)} Coins`;
  const shortBy = state.phase === 'insufficient' ? Math.max(0, Number(state.required) - Number(state.available)) : 0;

  const title =
    state.phase === 'done'
      ? 'Picture unlocked'
      : state.phase === 'insufficient'
        ? 'Not enough coins'
        : state.phase === 'not_for_sale'
          ? 'Nothing to unlock'
          : 'Unlock this picture?';

  return (
    <Sheet visible={visible} onClose={close} title={title} dismissible={!submitting && !selecting}>
      {image.image_url ? (
        <View style={styles.previewWrap}>
          <Image source={{ uri: image.image_url }} style={styles.preview} />
        </View>
      ) : null}

      {state.phase === 'done' ? (
        <>
          <Text style={styles.text} accessibilityLiveRegion="polite">
            {state.already ? "You'd already unlocked this picture — nothing was charged." : `${formatCoins(state.charged)} coins were deducted from your wallet.`}
          </Text>
          <View style={styles.row}>
            <Text style={styles.rowLabel}>Wallet balance</Text>
            <CoinAmount value={state.balance.total_balance} size={16} />
          </View>
          <Button label="Use this picture" variant="success" onPress={selectImage} loading={selecting} disabled={selecting} />
          <Button label="Keep browsing" variant="secondary" onPress={close} disabled={selecting} />
        </>
      ) : state.phase === 'insufficient' ? (
        <>
          <Text style={styles.text}>Unlocking this picture needs more coins than your wallet has right now. Nothing was charged.</Text>
          <View style={styles.rowGroup}>
            <View style={styles.row}>
              <Text style={styles.rowLabel}>Price</Text>
              <CoinAmount value={state.required} size={16} />
            </View>
            <View style={styles.row}>
              <Text style={styles.rowLabel}>You have</Text>
              <CoinAmount value={state.available} size={16} />
            </View>
            <View style={styles.row}>
              <Text style={styles.rowLabel}>You need</Text>
              <CoinAmount value={shortBy} size={16} />
            </View>
          </View>
          <Button label="Add coins" artwork="deposit" variant="success" onPress={() => go('/deposit')} />
          <Button label="Close" variant="secondary" onPress={close} />
        </>
      ) : state.phase === 'not_for_sale' ? (
        <>
          <Text style={styles.text}>This picture isn&apos;t locked right now. Nothing was charged.</Text>
          <Button label="Close" onPress={close} />
        </>
      ) : (
        <>
          <Text style={styles.text}>
            {price === null ? '' : `${formatCoins(price)} coins`} will be deducted from your wallet balance — deposit balance first, then withdrawable winnings. You pay
            once and keep it.
          </Text>
          <View style={styles.rowGroup}>
            <View style={styles.row}>
              <Text style={styles.rowLabel}>Price</Text>
              <CoinAmount value={price} size={16} />
            </View>
            <View style={styles.row}>
              <Text style={styles.rowLabel}>Your balance</Text>
              <CoinAmount value={wallet?.total_balance} size={16} />
            </View>
          </View>
          {state.phase === 'confirm' && state.notice ? <Notice tone={state.notice.tone}>{state.notice.text}</Notice> : null}
          <Button label={label} loading={submitting} onPress={submit} accessibilityLabel={submitting ? 'Unlocking' : `${label}. Confirm and pay`} />
          <Button label="Cancel" variant="secondary" onPress={close} disabled={submitting} />
        </>
      )}
    </Sheet>
  );
}

const useStyles = makeStyles(({ colors: c }) => ({
  text: { ...TYPE.body, color: c.fg2 },
  rowGroup: { gap: SPACE.xs },
  row: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    backgroundColor: c.surface2,
    borderRadius: RADIUS.md,
    borderWidth: 1,
    borderColor: c.border,
    paddingHorizontal: SPACE.sm,
    paddingVertical: SPACE.sm,
  },
  rowLabel: { ...TYPE.bodyStrong, fontSize: 13, color: c.fg2 },
  previewWrap: { alignItems: 'center', paddingVertical: SPACE.xs },
  preview: { width: 120, height: 120, borderRadius: 60 },
}));
