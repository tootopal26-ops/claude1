import { useFonts } from 'expo-font';
import { useEffect, type ReactNode } from 'react';
import * as Notifications from 'expo-notifications';
import { router, Stack } from 'expo-router';
import { StatusBar } from 'expo-status-bar';
import { View } from 'react-native';
import { SafeAreaProvider } from 'react-native-safe-area-context';

import { AdsProvider } from '../src/ads/AdsContext';
import { SoundProvider } from '../src/sound/SoundContext';
import { AuthProvider, useAuth } from '../src/auth/AuthContext';
import { AppIntroGate, useAppIntro } from '../src/components/AppIntroGate';
import { LegalAcceptanceGate } from '../src/components/LegalAcceptanceGate';
import { BootScreen } from '../src/components/layout/BootScreen';
import { addPushTokenRefreshListener } from '../src/notifications/pushRegistration';
import { SectionsProvider } from '../src/sections/SectionsContext';
import { FONT_ASSETS } from '../src/theme/fonts';
import { DURATION, useReducedMotion } from '../src/theme/motion';
import { ThemeProvider, useTheme } from '../src/theme/ThemeContext';
import { TokenProvider } from '../src/tokens/TokenContext';
import { openAppLink } from '../src/utils/links';
import { WalletProvider } from '../src/wallet/WalletContext';

// The tabs sit under every pushed screen, so a cold start straight into a tournament (from a
// notification) still has Home to go back to.
export const unstable_settings = { anchor: '(tabs)' };

function navigateForNotification(response: Notifications.NotificationResponse): void {
  const data = response.notification.request.content.data as { tournament_id?: string; deep_link?: string } | undefined;
  const tournamentId = data?.tournament_id;
  if (typeof tournamentId === 'string' && tournamentId.length > 0) {
    router.push(`/tournament/${tournamentId}`);
  } else if (data?.deep_link) {
    openAppLink(data.deep_link);
  } else {
    router.push('/notifications');
  }
}

/**
 * Opens the right screen for a tapped push, in every state the app can be in when that
 * happens:
 *  - already open or backgrounded: `addNotificationResponseReceivedListener` fires live;
 *  - fully closed, so the tap is what launches the app (a "cold start"): there is no live
 *    event for that first tap — `getLastNotificationResponseAsync` is how Expo's own SDK 58
 *    docs say to read it once on mount. Cleared right after so a later re-mount (Fast
 *    Refresh, or this effect ever running again) can't re-open the same screen a second time.
 */
function useNotificationTapNavigation() {
  useEffect(() => {
    void (async () => {
      const launchedBy = await Notifications.getLastNotificationResponseAsync();
      if (launchedBy) {
        navigateForNotification(launchedBy);
        await Notifications.clearLastNotificationResponseAsync();
      }
    })();

    const subscription = Notifications.addNotificationResponseReceivedListener(navigateForNotification);

    return () => subscription.remove();
  }, []);
}

function usePushTokenRefresh() {
  useEffect(() => {
    const subscription = addPushTokenRefreshListener();
    return () => subscription.remove();
  }, []);
}

/**
 * Decides what the app shows before any screen: the branded boot screen while the saved
 * sign-in is checked (or, if the server cannot be reached, the same screen with Retry), the
 * onboarding carousel for a signed-out player who hasn't seen it yet, the acceptance screen
 * whenever a signed-in player has an outstanding legal document — real the moment staff
 * publish a revision to one they had accepted — and otherwise the navigator.
 */
function AppGate() {
  const { user, isLoading, bootError, retryBoot, needsLegalAcceptance } = useAuth();
  const appIntro = useAppIntro();
  // A font failing to load (fontError) isn't treated as fatal — the custom fonts are bundled
  // and already verified, so this is only a safety net against getting stuck on BootScreen.
  const [fontsLoaded, fontError] = useFonts(FONT_ASSETS);

  if (bootError) {
    return <BootScreen error={bootError} onRetry={retryBoot} />;
  }

  // A cached user skips BootScreen even while isLoading/appIntro.loading are still settling in
  // the background (same optimistic-render rule as below) — onboarding is only ever a concern
  // for a signed-out session, so a returning signed-in player never waits on either fetch.
  if ((isLoading && !user) || (!fontsLoaded && !fontError) || (appIntro.loading && !user)) {
    return <BootScreen />;
  }

  if (!user && !appIntro.seen && appIntro.slides.length > 0) {
    return <AppIntroGate slides={appIntro.slides} onDone={appIntro.markSeen} />;
  }

  if (user && needsLegalAcceptance) {
    return <LegalAcceptanceGate />;
  }

  return <ThemedStack signedIn={user !== null} />;
}

/**
 * Paints the theme's canvas behind everything (so no white strip can show
 * behind the status bar, the keyboard or between screens) and keeps the
 * status-bar icons light — every Mini Max theme is dark.
 */
function ThemedRoot({ children }: { children: ReactNode }) {
  const { colors } = useTheme();

  return (
    <View style={{ flex: 1, backgroundColor: colors.bg }}>
      <StatusBar style="light" />
      {children}
    </View>
  );
}

/**
 * Every screen outside the three tabs is pushed on this stack and slides in from the right
 * (a fade under reduced motion); Android Back and the header back button pop it. Signed-out
 * players can reach only sign-in and the legal texts — the guard, not each screen, enforces it.
 */
function ThemedStack({ signedIn }: { signedIn: boolean }) {
  const { colors, resolveFont } = useTheme();
  const reduced = useReducedMotion();

  return (
    <Stack
      screenOptions={{
        headerShown: true,
        headerStyle: { backgroundColor: colors.bg },
        headerTintColor: colors.fg,
        // React Navigation's native header renders its own internal Text, outside the
        // src/theme/Text.tsx wrapper's reach, so it needs the active Font Theme applied here
        // directly. fontWeight resets to 'normal' once baked into the resolved font file, same
        // as the Text wrapper, so Android doesn't also synthesise a fake bold on top of it.
        headerTitleStyle: { color: colors.fg, fontWeight: 'normal', fontSize: 17, fontFamily: resolveFont('700') },
        headerShadowVisible: false,
        headerBackButtonDisplayMode: 'minimal',
        contentStyle: { backgroundColor: colors.bg },
        animation: reduced ? 'fade' : 'slide_from_right',
        animationDuration: DURATION.screen,
      }}
    >
      <Stack.Protected guard={signedIn} redirectTo="/login">
        <Stack.Screen name="(tabs)" options={{ headerShown: false, title: 'Home' }} />
        <Stack.Screen name="tournaments" options={{ title: 'Tournaments' }} />
        <Stack.Screen name="game/[id]" options={{ title: 'Tournaments' }} />
        <Stack.Screen name="tournament/[id]/index" options={{ title: 'Tournament' }} />
        <Stack.Screen name="tournament/[id]/results" options={{ title: 'Results' }} />
        <Stack.Screen name="account" options={{ title: 'My Profile' }} />
        <Stack.Screen name="profile-images" options={{ title: 'Profile pictures' }} />
        <Stack.Screen name="notifications" options={{ title: 'Notifications' }} />
        <Stack.Screen name="wallet" options={{ title: 'Wallet' }} />
        <Stack.Screen name="deposit" options={{ title: 'Add coins' }} />
        <Stack.Screen name="withdraw" options={{ title: 'Withdraw' }} />
        <Stack.Screen name="settings" options={{ title: 'Settings' }} />
        <Stack.Screen name="matches" options={{ title: 'My matches' }} />
        <Stack.Screen name="ads-earning" options={{ title: 'Ads Earning' }} />
        <Stack.Screen name="token-exchange" options={{ title: 'Exchange tokens' }} />
        <Stack.Screen name="referral" options={{ title: 'Refer & Earn' }} />
      </Stack.Protected>
      <Stack.Protected guard={!signedIn} redirectTo="/">
        <Stack.Screen name="login" options={{ headerShown: false, animation: 'fade' }} />
      </Stack.Protected>
      <Stack.Screen name="legal" options={{ title: 'Terms and privacy' }} />
    </Stack>
  );
}

export default function RootLayout() {
  useNotificationTapNavigation();
  usePushTokenRefresh();

  return (
    <SafeAreaProvider>
      <ThemeProvider>
        <SoundProvider>
          <ThemedRoot>
            <AuthProvider>
              <WalletProvider>
                <TokenProvider>
                  <SectionsProvider>
                    <AdsProvider>
                      <AppGate />
                    </AdsProvider>
                  </SectionsProvider>
                </TokenProvider>
              </WalletProvider>
            </AuthProvider>
          </ThemedRoot>
        </SoundProvider>
      </ThemeProvider>
    </SafeAreaProvider>
  );
}
