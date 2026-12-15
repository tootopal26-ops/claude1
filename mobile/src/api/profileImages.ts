import { apiRequest } from './client';
import type { ProfileImageItem, ProfileImageUnlockResult, User } from '../types';

/** Every offered profile picture with this player's price, ownership and selection. */
export function fetchProfileImages() {
  return apiRequest<{ data: ProfileImageItem[] }>('/profile/images');
}

/** Sets an already-free-or-owned picture as the player's avatar — same response shape as /profile/avatar. */
export function selectProfileImage(id: number) {
  return apiRequest<{ data: User }>(`/profile/images/${id}/select`, { method: 'POST' });
}

/**
 * Buys a picture. `expectedPrice` is the price the player confirmed on screen; the
 * server charges its own stored price and refuses (409) if it no longer matches.
 */
export function unlockProfileImage(id: number, expectedPrice: number) {
  return apiRequest<ProfileImageUnlockResult>(`/profile/images/${id}/unlock`, {
    method: 'POST',
    body: { expected_price: expectedPrice },
  });
}
