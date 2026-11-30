import { ImageManipulator, SaveFormat } from 'expo-image-manipulator';

/** The server's own hard limit (see backend AvatarImageProcessor) — this is what the result
 *  is measured against, not a client-only guess. */
const MAX_UPLOAD_BYTES = 1_000_000;
/** Comfortably above the server's own 512×512 target, so it has real detail to downsample
 *  from, without sending a full-resolution photo over the network. */
const MAX_DIMENSION = 1024;
/** Tried in order until the result is under the limit; the server re-compresses regardless,
 *  so this only has to be good enough to keep the upload itself small and fast. */
const QUALITY_STEPS = [0.85, 0.7, 0.55, 0.4];

export type PreparedAvatar = { uri: string; sizeBytes: number };

/**
 * Centre-crops a locally picked image to a square (defensively — the picker's own crop step
 * should already have done this, but this never trusts that alone), then resizes and
 * compresses it until the result is under the server's 1 MB limit, trying progressively lower
 * quality rather than shrinking the square further. If even the lowest quality step is still
 * over the limit (practically never at this resolution), the smallest result found is
 * returned anyway — the server enforces the limit on its own re-encoded output regardless.
 */
export async function prepareAvatarForUpload(uri: string, width: number, height: number): Promise<PreparedAvatar> {
  const side = Math.min(width, height);
  const originX = Math.max(0, Math.floor((width - side) / 2));
  const originY = Math.max(0, Math.floor((height - side) / 2));

  let smallest: PreparedAvatar | null = null;

  for (const quality of QUALITY_STEPS) {
    const rendered = await ImageManipulator.manipulate(uri)
      .crop({ originX, originY, width: side, height: side })
      .resize({ width: MAX_DIMENSION, height: MAX_DIMENSION })
      .renderAsync();
    const saved = await rendered.saveAsync({ compress: quality, format: SaveFormat.JPEG, base64: true });
    const sizeBytes = saved.base64 ? Math.ceil((saved.base64.length * 3) / 4) : Number.MAX_SAFE_INTEGER;

    if (smallest === null || sizeBytes < smallest.sizeBytes) {
      smallest = { uri: saved.uri, sizeBytes };
    }
    if (sizeBytes <= MAX_UPLOAD_BYTES) {
      return { uri: saved.uri, sizeBytes };
    }
  }

  return smallest!;
}
