import * as ImagePicker from 'expo-image-picker';
import { useRouter } from 'expo-router';
import { useCallback, useEffect, useRef, useState } from 'react';
import { Image, Pressable, RefreshControl, ScrollView, useWindowDimensions, View } from 'react-native';
import { Text } from '../src/theme/Text';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import { ApiError } from '../src/api/client';
import { fetchSessions, removeAvatar, revokeSession, updateAvatar } from '../src/api/profile';
import { useAuth } from '../src/auth/AuthContext';
import { AmbientGlow } from '../src/components/AmbientGlow';
import { Avatar } from '../src/components/avatar/Avatar';
import { Button } from '../src/components/Button';
import { PressableScale } from '../src/components/interaction/PressableScale';
import { Notice } from '../src/components/Notice';
import { Sheet } from '../src/components/sheet/Sheet';
import { ErrorState, Skeleton } from '../src/components/states/States';
import { StatusChip } from '../src/components/StatusChip';
import { useSound } from '../src/sound/SoundContext';
import { glassPanel } from '../src/theme/glass';
import { Icon } from '../src/theme/icons';
import { makeStyles, useTheme } from '../src/theme/ThemeContext';
import { MAX_CONTENT_WIDTH, RADIUS, SIZE, SPACE, TYPE } from '../src/theme/tokens';
import type { Session } from '../src/types';
import { prepareAvatarForUpload } from '../src/utils/avatarImage';
import { formatMobile } from '../src/utils/mobileNumber';
import { formatDate, formatDateTime } from '../src/utils/time';
import { useRetained } from '../src/utils/useRetained';

/**
 * My Profile: the account details the server holds for this player (read-only — there is no
 * edit endpoint) and the devices signed in to it, each of which can be signed out.
 */
type AvatarStep = { name: 'menu' } | { name: 'preview'; uri: string } | { name: 'done' };

export default function AccountScreen() {
  const { user, setUser } = useAuth();
  const router = useRouter();
  const styles = useStyles();
  const { colors } = useTheme();
  const sound = useSound();
  const insets = useSafeAreaInsets();
  const { width } = useWindowDimensions();
  const contentWidth = Math.min(width, MAX_CONTENT_WIDTH) - SPACE.md * 2;
  const [sessions, setSessions] = useState<Session[] | null>(null);
  const [failed, setFailed] = useState(false);
  const [refreshing, setRefreshing] = useState(false);
  const [revoking, setRevoking] = useState<Session | null>(null);
  const [busy, setBusy] = useState(false);
  const [revokeError, setRevokeError] = useState<string | null>(null);
  const shownRevoking = useRetained(revoking);
  const [avatarStep, setAvatarStep] = useState<AvatarStep | null>(null);
  const [avatarError, setAvatarError] = useState<string | null>(null);
  const [avatarBusy, setAvatarBusy] = useState(false);
  const sendingAvatar = useRef(false);

  const load = useCallback(async () => {
    try {
      const response = await fetchSessions();
      setSessions(response.data);
      setFailed(false);
    } catch {
      setFailed(true);
    }
  }, []);

  useEffect(() => {
    void load();
  }, [load]);

  const openAvatarMenu = () => {
    setAvatarError(null);
    setAvatarStep({ name: 'menu' });
  };

  const closeAvatarSheet = () => {
    if (!avatarBusy) setAvatarStep(null);
  };

  /** Launches the gallery picker (square crop built in), then compresses the result
   *  client-side before it ever reaches the preview — see utils/avatarImage.ts. */
  const pickAvatar = async () => {
    setAvatarError(null);
    const permission = await ImagePicker.requestMediaLibraryPermissionsAsync();
    if (!permission.granted) {
      setAvatarError('Allow photo access in your device settings to change your profile picture.');
      return;
    }

    const result = await ImagePicker.launchImageLibraryAsync({ mediaTypes: 'images', allowsEditing: true, aspect: [1, 1], quality: 1 });
    if (result.canceled || result.assets.length === 0) return;

    const asset = result.assets[0];
    try {
      const prepared = await prepareAvatarForUpload(asset.uri, asset.width, asset.height);
      setAvatarStep({ name: 'preview', uri: prepared.uri });
    } catch {
      setAvatarError("That photo couldn't be processed. Try a different one.");
    }
  };

  const confirmAvatar = async (uri: string) => {
    if (sendingAvatar.current) return;
    sendingAvatar.current = true;
    setAvatarBusy(true);
    setAvatarError(null);
    try {
      const response = await updateAvatar(uri);
      setUser(response.data);
      sound.playSuccess();
      setAvatarStep({ name: 'done' });
    } catch (error) {
      sound.playError();
      setAvatarError(error instanceof ApiError ? error.message : "Couldn't reach Mini Max. Check your connection and try again.");
    } finally {
      sendingAvatar.current = false;
      setAvatarBusy(false);
    }
  };

  const confirmRemoveAvatar = async () => {
    if (sendingAvatar.current) return;
    sendingAvatar.current = true;
    setAvatarBusy(true);
    setAvatarError(null);
    try {
      const response = await removeAvatar();
      setUser(response.data);
      sound.playSuccess();
      setAvatarStep({ name: 'done' });
    } catch (error) {
      sound.playError();
      setAvatarError(error instanceof ApiError ? error.message : "Couldn't reach Mini Max. Check your connection and try again.");
    } finally {
      sendingAvatar.current = false;
      setAvatarBusy(false);
    }
  };

  if (!user) return null;

  const details: { label: string; value: string | null | undefined }[] = [
    { label: 'Username', value: user.username },
    { label: 'Mobile number', value: formatMobile(user.mobile) },
    { label: 'Email', value: user.email },
    { label: 'State', value: user.state },
    { label: 'Member since', value: user.member_since ? formatDate(user.member_since) : null },
  ];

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
          <View style={styles.identity}>
            <PressableScale onPress={openAvatarMenu} sound="click" style={styles.avatarPressable} accessibilityRole="button" accessibilityLabel="Change profile picture">
              <Avatar username={user.username} uri={user.avatar_url} size={SIZE.avatarPodium} ring="home" />
              <View style={styles.avatarBadge}>
                <Icon name="upload" size={13} color={colors.onBrand} />
              </View>
            </PressableScale>
            <View style={styles.identityText}>
              <Text style={styles.name} numberOfLines={1}>
                {user.username}
              </Text>
              <Pressable onPress={openAvatarMenu} accessibilityRole="button" accessibilityLabel="Change profile picture" hitSlop={4}>
                <Text style={[styles.meta, styles.changeLink]}>Change profile picture</Text>
              </Pressable>
            </View>
          </View>

          <View style={styles.panel}>
            {details
              .filter((detail) => detail.value)
              .map((detail, index, list) => (
                <View key={detail.label} style={[styles.detail, index < list.length - 1 && styles.divider]}>
                  <Text style={styles.detailLabel}>{detail.label}</Text>
                  <Text style={styles.detailValue} selectable numberOfLines={1}>
                    {detail.value}
                  </Text>
                </View>
              ))}
          </View>

          <Pressable
            style={styles.referralRow}
            onPress={() => router.push('/referral')}
            accessibilityRole="button"
            accessibilityLabel="Refer & Earn"
          >
            <View style={styles.referralIcon}>
              <Icon name="users" size={20} />
            </View>
            <View style={styles.referralText}>
              <Text style={styles.referralTitle}>Refer & Earn</Text>
              <Text style={styles.meta}>Share your code, earn coins together.</Text>
            </View>
            <Icon name="chevron-right" size={18} color={colors.fg3} />
          </Pressable>

          <Text style={styles.sectionTitle} accessibilityRole="header">
            Signed-in devices
          </Text>
          {failed && !sessions ? (
            <ErrorState compact title="Couldn't load your devices" onRetry={() => load()} />
          ) : !sessions ? (
            <Skeleton height={120} radius={RADIUS.lg} />
          ) : (
            <View style={styles.panel}>
              {sessions.map((session, index) => (
                <View key={session.id} style={[styles.session, index < sessions.length - 1 && styles.divider]}>
                  <View style={styles.sessionIcon}>
                    <Icon name="user" size={20} />
                  </View>
                  <View style={styles.sessionText}>
                    <Text style={styles.detailValue} numberOfLines={1}>
                      {session.device_name || 'Unnamed device'}
                    </Text>
                    <Text style={styles.meta}>{session.last_used_at ? `Last active ${formatDateTime(session.last_used_at)}` : `Signed in ${formatDateTime(session.created_at)}`}</Text>
                  </View>
                  {session.is_current ? (
                    <StatusChip tone="success" label="This device" />
                  ) : (
                    <Button
                      label="Sign out"
                      size="sm"
                      variant="secondary"
                      onPress={() => {
                        setRevokeError(null);
                        setRevoking(session);
                      }}
                      accessibilityLabel={`Sign out ${session.device_name || 'this device'}`}
                    />
                  )}
                </View>
              ))}
            </View>
          )}
        </View>
      </ScrollView>

      <Sheet
        visible={revoking !== null}
        onClose={() => setRevoking(null)}
        title="Sign out device?"
        subtitle={`${shownRevoking?.device_name || 'The device'} will need the password to sign in again.`}
        dismissible={!busy}
      >
        {revokeError ? <Notice tone="danger">{revokeError}</Notice> : null}
        <Button
          label="Sign out device"
          variant="danger"
          loading={busy}
          onPress={async () => {
            if (!revoking) return;
            setBusy(true);
            try {
              await revokeSession(revoking.id);
              setRevoking(null);
              await load();
            } catch (error) {
              setRevokeError(error instanceof ApiError ? error.message : "We couldn't reach Mini Max. Try again.");
            } finally {
              setBusy(false);
            }
          }}
        />
        <Button label="Cancel" variant="secondary" onPress={() => setRevoking(null)} disabled={busy} />
      </Sheet>

      <Sheet
        visible={avatarStep !== null}
        onClose={closeAvatarSheet}
        title={avatarStep?.name === 'done' ? "You're all set" : 'Profile picture'}
        dismissible={!avatarBusy}
        variant="bottom"
      >
        {avatarError ? <Notice tone="danger">{avatarError}</Notice> : null}

        {avatarStep?.name === 'menu' && (
          <>
            <Button label="Choose photo" icon="upload" onPress={() => void pickAvatar()} disabled={avatarBusy} />
            <Button
              label="Choose from gallery"
              variant="secondary"
              icon="image"
              onPress={() => {
                closeAvatarSheet();
                router.push('/profile-images');
              }}
              disabled={avatarBusy}
            />
            {user.avatar_url ? (
              <Button label="Remove photo" variant="secondary" onPress={() => void confirmRemoveAvatar()} loading={avatarBusy} disabled={avatarBusy} />
            ) : null}
            <Button label="Cancel" variant="secondary" onPress={closeAvatarSheet} disabled={avatarBusy} />
          </>
        )}

        {avatarStep?.name === 'preview' && (
          <>
            <View style={styles.avatarPreviewWrap}>
              <Image source={{ uri: avatarStep.uri }} style={styles.avatarPreviewImage} />
            </View>
            <Button label="Use this photo" variant="success" onPress={() => void confirmAvatar(avatarStep.uri)} loading={avatarBusy} disabled={avatarBusy} />
            <Button label="Choose another" variant="secondary" onPress={() => void pickAvatar()} disabled={avatarBusy} />
            <Button label="Cancel" variant="secondary" onPress={closeAvatarSheet} disabled={avatarBusy} />
          </>
        )}

        {avatarStep?.name === 'done' && (
          <>
            <View style={styles.avatarSuccess} accessibilityLiveRegion="polite">
              <Icon name="check-circle" size={52} />
              <Text style={styles.avatarSuccessText}>Your profile picture is updated.</Text>
            </View>
            <Button label="Done" variant="secondary" onPress={closeAvatarSheet} />
          </>
        )}
      </Sheet>
    </View>
  );
}

const useStyles = makeStyles(({ colors: c }) => ({
  screen: { flex: 1 },
  content: { alignItems: 'center', paddingTop: SPACE.md },
  column: { gap: SPACE.md },
  identity: { flexDirection: 'row', alignItems: 'center', gap: SPACE.sm },
  avatarPressable: { position: 'relative' },
  avatarBadge: {
    position: 'absolute',
    right: -2,
    bottom: -2,
    width: 22,
    height: 22,
    borderRadius: 11,
    backgroundColor: c.brand,
    borderWidth: 2,
    borderColor: c.bg,
    alignItems: 'center',
    justifyContent: 'center',
  },
  identityText: { flex: 1, minWidth: 0, gap: 2 },
  name: { ...TYPE.screenTitle, color: c.fg },
  meta: { ...TYPE.meta, color: c.fg3 },
  changeLink: { ...TYPE.meta, color: c.brandText },
  avatarPreviewWrap: { alignItems: 'center', paddingVertical: SPACE.xs },
  avatarPreviewImage: { width: 160, height: 160, borderRadius: 80 },
  avatarSuccess: { alignItems: 'center', gap: SPACE.xs, paddingVertical: SPACE.xs },
  avatarSuccessText: { ...TYPE.cardTitle, color: c.fg },
  panel: { ...glassPanel(c), borderRadius: RADIUS.lg, overflow: 'hidden' },
  detail: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', gap: SPACE.sm, minHeight: 52, paddingHorizontal: SPACE.md },
  divider: { borderBottomWidth: 1, borderBottomColor: c.border },
  detailLabel: { ...TYPE.body, color: c.fg3 },
  detailValue: { ...TYPE.bodyStrong, color: c.fg, flexShrink: 1, textAlign: 'right' },
  referralRow: { ...glassPanel(c), flexDirection: 'row', alignItems: 'center', gap: SPACE.sm, borderRadius: RADIUS.lg, minHeight: 64, paddingHorizontal: SPACE.md },
  referralIcon: { width: 36, height: 36, borderRadius: RADIUS.sm, backgroundColor: c.surface2, alignItems: 'center', justifyContent: 'center' },
  referralText: { flex: 1, minWidth: 0, gap: 2 },
  referralTitle: { ...TYPE.bodyStrong, color: c.fg },
  sectionTitle: { ...TYPE.section, color: c.fg, marginTop: SPACE.xs },
  session: { flexDirection: 'row', alignItems: 'center', gap: SPACE.sm, minHeight: 64, paddingHorizontal: SPACE.md, paddingVertical: SPACE.xs },
  sessionIcon: { width: 36, height: 36, borderRadius: RADIUS.sm, backgroundColor: c.surface2, alignItems: 'center', justifyContent: 'center' },
  sessionText: { flex: 1, minWidth: 0, gap: 2 },
}));
