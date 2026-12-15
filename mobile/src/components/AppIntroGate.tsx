import * as SecureStore from 'expo-secure-store';
import { useEffect, useRef, useState, type ComponentRef } from 'react';
import { Image, ScrollView, View, type NativeScrollEvent, type NativeSyntheticEvent } from 'react-native';
import { Text } from '../theme/Text';

import { fetchAppIntroSlides } from '../api/appIntro';
import type { AppIntroSlide } from '../types';
import { useTheme, makeStyles } from '../theme/ThemeContext';
import { ASPECT, RADIUS, SPACE, TYPE } from '../theme/tokens';
import { Icon } from '../theme/icons';
import { Button } from './Button';

const SEEN_KEY = 'minimax_app_intro_seen';

/**
 * Whether the onboarding carousel (Admin > App Intro) should be shown, and the slides to
 * show it with. Resolved once per cold start: the "seen" flag (device-local — it is not
 * tied to an account, so it survives logging out and back in) and the current slides load
 * together, and nothing is shown while either is still in flight. A fetch failure or an
 * empty/all-hidden carousel is treated the same as "already seen" — onboarding is never
 * allowed to block sign-in.
 */
export function useAppIntro() {
  const [state, setState] = useState<{ loading: boolean; slides: AppIntroSlide[]; seen: boolean }>({
    loading: true,
    slides: [],
    seen: false,
  });

  useEffect(() => {
    let active = true;

    void (async () => {
      const [seenValue, response] = await Promise.all([
        SecureStore.getItemAsync(SEEN_KEY).catch(() => null),
        fetchAppIntroSlides().catch(() => ({ data: [] })),
      ]);

      if (active) {
        setState({ loading: false, slides: response.data, seen: seenValue === '1' });
      }
    })();

    return () => {
      active = false;
    };
  }, []);

  const markSeen = () => {
    setState((previous) => ({ ...previous, seen: true }));
    SecureStore.setItemAsync(SEEN_KEY, '1').catch(() => undefined);
  };

  return { ...state, markSeen };
}

type Props = { slides: AppIntroSlide[]; onDone: () => void };

/**
 * Rendered in place of the whole app (see app/_layout.tsx) for a signed-out player who
 * hasn't seen the onboarding carousel yet. Swipe or Next/Skip move through it; either
 * reaching the end or tapping Skip marks it seen and hands back to the normal sign-in flow.
 */
export function AppIntroGate({ slides, onDone }: Props) {
  const styles = useStyles();
  const { colors } = useTheme();
  const [width, setWidth] = useState(0);
  const [index, setIndex] = useState(0);
  const scrollRef = useRef<ComponentRef<typeof ScrollView>>(null);
  const last = index === slides.length - 1;

  function handleScrollEnd(event: NativeSyntheticEvent<NativeScrollEvent>) {
    if (width === 0) return;
    setIndex(Math.round(event.nativeEvent.contentOffset.x / width));
  }

  function goNext() {
    if (last) {
      onDone();
      return;
    }

    scrollRef.current?.scrollTo({ x: (index + 1) * width, animated: true });
    setIndex(index + 1);
  }

  return (
    <View style={styles.root} onLayout={(event) => setWidth(event.nativeEvent.layout.width)}>
      {width > 0 && (
        <ScrollView
          ref={scrollRef}
          horizontal
          pagingEnabled
          showsHorizontalScrollIndicator={false}
          onMomentumScrollEnd={handleScrollEnd}
          accessibilityLabel={`Intro, slide ${index + 1} of ${slides.length}`}
        >
          {slides.map((slide) => (
            <View key={slide.id} style={[styles.slide, { width }]}>
              <View style={[styles.picture, { height: Math.round(width / ASPECT.hero) }]}>
                {slide.image_url ? (
                  <Image source={{ uri: slide.image_url }} style={styles.image} resizeMode="cover" accessibilityLabel={slide.title} />
                ) : (
                  <Icon name="image" size={30} />
                )}
              </View>

              <View style={styles.text}>
                <Text style={styles.title}>{slide.title}</Text>
                {slide.subtitle ? <Text style={styles.subtitle}>{slide.subtitle}</Text> : null}
              </View>
            </View>
          ))}
        </ScrollView>
      )}

      <View style={styles.dots} pointerEvents="none">
        {slides.map((slide, dot) => (
          <View key={slide.id} style={[styles.dot, { backgroundColor: dot === index ? colors.brandText : colors.fg3 }]} />
        ))}
      </View>

      <View style={styles.actions}>
        <Button label="Skip" variant="text" onPress={onDone} style={styles.skip} />
        <Button label={last ? 'Get started' : 'Next'} onPress={goNext} style={styles.next} />
      </View>
    </View>
  );
}

const useStyles = makeStyles(({ colors: c }) => ({
  root: { flex: 1, backgroundColor: c.bg, paddingTop: 64, paddingBottom: SPACE.xl },
  slide: { alignItems: 'center', paddingHorizontal: SPACE.xl },
  picture: {
    width: '100%',
    borderRadius: RADIUS.xl,
    overflow: 'hidden',
    backgroundColor: c.surface,
    borderWidth: 1,
    borderColor: c.border,
    alignItems: 'center',
    justifyContent: 'center',
  },
  image: { width: '100%', height: '100%' },
  text: { marginTop: SPACE.xl, alignItems: 'center', gap: SPACE.xs },
  title: { ...TYPE.screenTitle, color: c.fg, textAlign: 'center' },
  subtitle: { ...TYPE.body, color: c.fg2, textAlign: 'center' },
  dots: { flexDirection: 'row', justifyContent: 'center', gap: 6, marginTop: SPACE.lg },
  dot: { width: 6, height: 6, borderRadius: 3 },
  actions: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', paddingHorizontal: SPACE.xl, marginTop: SPACE.lg },
  skip: { minWidth: 80 },
  next: { minWidth: 160 },
}));
