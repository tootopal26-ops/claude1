import { apiRequest } from './client';
import type { AppIntroSlide } from '../types';

/** The onboarding carousel, as configured in Admin > App Intro. Reachable before sign-in. */
export function fetchAppIntroSlides() {
  return apiRequest<{ data: AppIntroSlide[] }>('/app-intro', { authenticated: false });
}
