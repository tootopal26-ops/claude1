import { apiRequest } from './client';
import type { ProfileStats, Session, User } from '../types';

export function fetchProfileStats() {
  return apiRequest<{ data: ProfileStats }>('/profile/stats');
}

/** `uri` is a local file (from the picker, already compressed — see utils/avatarImage.ts). */
export function updateAvatar(uri: string) {
  const form = new FormData();
  // RN's FormData accepts this {uri, name, type} shape in place of a real Blob/File.
  form.append('avatar', { uri, name: 'avatar.jpg', type: 'image/jpeg' } as unknown as Blob);

  return apiRequest<{ data: User }>('/profile/avatar', { method: 'POST', body: form });
}

export function removeAvatar() {
  return apiRequest<{ data: User }>('/profile/avatar', { method: 'DELETE' });
}

export function fetchSessions() {
  return apiRequest<{ data: Session[] }>('/sessions');
}

export function revokeSession(id: number) {
  return apiRequest<{ data: unknown }>(`/sessions/${id}`, { method: 'DELETE' });
}
