#!/usr/bin/env python3
"""
Cuts two side-by-side icons out of one supplied image — a left one and a right one, split at
the fully-transparent gap between them — and writes them to mobile/assets. Used for every
"two replacement icons in one image" drop since the per-kill/prize-pool pair: the source
already carries real alpha transparency (not a white background), so there is no flood fill
or colour-to-alpha unmixing to do, only trimming each half to its own content, dropping small
speckles, and scaling with premultiplied alpha so its longest side is 256 px (the same
convention as extract-metric-icons.py).

Usage: python3 -I extract-metric-icons-v2.py <the supplied image> <mobile/assets dir> [left-output] [right-output]
Output paths default to icons/per-kill.png and icons/prize-pool.png (that pair's original use).
"""
import os
import sys
from collections import deque

import numpy as np
from PIL import Image

LONGEST_SIDE = 256
ALPHA_CONTENT = 15   # a pixel counts as part of an icon above this alpha
MIN_PIECE_PX = 400   # smaller detached pieces are noise, not artwork
EDGE_BAND_PX = 2
DEFAULT_OUTPUTS = ['icons/per-kill.png', 'icons/prize-pool.png']


def grow(mask: np.ndarray, steps: int) -> np.ndarray:
    out = mask.copy()
    for _ in range(steps):
        g = out.copy()
        g[1:, :] |= out[:-1, :]
        g[:-1, :] |= out[1:, :]
        g[:, 1:] |= out[:, :-1]
        g[:, :-1] |= out[:, 1:]
        out = g
    return out


def drop_specks(alpha: np.ndarray) -> np.ndarray:
    """Keeps only connected pieces of at least MIN_PIECE_PX visible pixels."""
    h, w = alpha.shape
    solid = alpha > 0.1
    label = np.zeros((h, w), np.int32)
    keep = np.zeros((h, w), bool)
    current = 0
    for sy, sx in zip(*np.nonzero(solid)):
        if label[sy, sx]:
            continue
        current += 1
        label[sy, sx] = current
        piece = [(sy, sx)]
        queue = deque(piece)
        while queue:
            y, x = queue.popleft()
            for ny, nx in ((y - 1, x), (y + 1, x), (y, x - 1), (y, x + 1)):
                if 0 <= ny < h and 0 <= nx < w and solid[ny, nx] and not label[ny, nx]:
                    label[ny, nx] = current
                    queue.append((ny, nx))
                    piece.append((ny, nx))
        if len(piece) >= MIN_PIECE_PX:
            ys, xs = zip(*piece)
            keep[list(ys), list(xs)] = True
    return np.where(grow(keep, EDGE_BAND_PX), alpha, 0.0)


def premultiplied_resize(img: Image.Image, size: tuple[int, int]) -> Image.Image:
    a = np.asarray(img).astype(np.float64) / 255.0
    rgb = a[:, :, :3] * a[:, :, 3:4]
    channels = [Image.fromarray((rgb[:, :, i] * 255).round().astype(np.uint8)).resize(size, Image.LANCZOS) for i in range(3)]
    alpha = Image.fromarray((a[:, :, 3] * 255).round().astype(np.uint8)).resize(size, Image.LANCZOS)
    al = np.asarray(alpha).astype(np.float64) / 255.0
    out = np.zeros((size[1], size[0], 4), np.uint8)
    for i in range(3):
        c = np.asarray(channels[i]).astype(np.float64) / 255.0
        out[:, :, i] = np.where(al > 0, np.clip(c / np.maximum(al, 1e-6), 0, 1) * 255, 0).round().astype(np.uint8)
    out[:, :, 3] = np.asarray(alpha)
    return Image.fromarray(out, 'RGBA')


def split_halves(rgba: np.ndarray) -> list[tuple[int, int]]:
    """Column ranges (x0, x1) of each icon, split at the transparent gap between them."""
    alpha = rgba[:, :, 3]
    has_content = (alpha > ALPHA_CONTENT).any(axis=0)
    content_cols = np.nonzero(has_content)[0]
    gap_cols = np.nonzero(~has_content)[0]
    w = alpha.shape[1]
    gap_cols = gap_cols[(gap_cols > content_cols.min()) & (gap_cols < content_cols.max())]
    if len(gap_cols) == 0:
        raise SystemExit('No transparent gap found between icons — is this really a two-icon image?')
    gap_mid = (gap_cols.min() + gap_cols.max()) // 2
    return [(0, gap_mid), (gap_mid, w)]


def extract(rgba: np.ndarray, col_range: tuple[int, int]) -> Image.Image:
    x0, x1 = col_range
    piece = rgba[:, x0:x1, :].astype(np.float64)
    alpha = piece[:, :, 3] / 255.0
    alpha = np.where(alpha * 255 > ALPHA_CONTENT, alpha, 0.0)
    alpha = drop_specks(alpha)

    ys, xs = np.nonzero(alpha > 0)
    y0, y1, xx0, xx1 = ys.min(), ys.max() + 1, xs.min(), xs.max() + 1
    pad = 4
    out = np.zeros((y1 - y0 + 2 * pad, xx1 - xx0 + 2 * pad, 4), np.uint8)
    out[pad:-pad, pad:-pad, :3] = piece[y0:y1, xx0:xx1, :3].round().astype(np.uint8)
    out[pad:-pad, pad:-pad, 3] = (alpha[y0:y1, xx0:xx1] * 255).round().astype(np.uint8)
    return Image.fromarray(out, 'RGBA')


def main() -> None:
    if len(sys.argv) not in (3, 5):
        sys.exit(__doc__)

    source = Image.open(sys.argv[1]).convert('RGBA')
    rgba = np.asarray(source)
    assets = sys.argv[2]
    outputs = sys.argv[3:5] if len(sys.argv) == 5 else DEFAULT_OUTPUTS

    for col_range, relative in zip(split_halves(rgba), outputs):
        icon = extract(rgba, col_range)
        w, h = icon.size
        scale = LONGEST_SIDE / max(w, h)
        icon = premultiplied_resize(icon, (max(1, round(w * scale)), max(1, round(h * scale))))
        path = os.path.join(assets, relative)
        icon.save(path, optimize=True)
        print(f'{relative}: {icon.size[0]}x{icon.size[1]}')


if __name__ == '__main__':
    main()
