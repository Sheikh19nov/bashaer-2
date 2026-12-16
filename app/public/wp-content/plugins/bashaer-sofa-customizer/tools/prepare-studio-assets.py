"""
Studio rebuild for sofa customizer bases and masks.

Composites transparent cutouts onto pure white, removes black-matte fringes,
adds a soft contact shadow, upscales soft bases, and feathers mask edges.
Originals in each product's _orig folder are left untouched.
"""

from __future__ import annotations

import os
import shutil

import cv2
import numpy as np
from PIL import Image

ROOT = os.path.join(os.path.dirname(os.path.dirname(os.path.abspath(__file__))), "assets", "sofas")
SWING_TOKENS = ("swing", "egg-chair", "hanging", "macrame")
TARGET_LONG = 1800


def is_swing(slug: str) -> bool:
    return any(token in slug for token in SWING_TOKENS)


def load_rgba(path: str) -> np.ndarray:
    return np.array(Image.open(path).convert("RGBA"))


def save_webp(path: str, rgb: np.ndarray) -> None:
    Image.fromarray(np.clip(rgb, 0, 255).astype(np.uint8), "RGB").save(
        path, "WEBP", quality=90, method=4
    )


def save_png(path: str, rgba: np.ndarray) -> None:
    Image.fromarray(rgba, "RGBA").save(path, "PNG", compress_level=3)


def scale_for(width: int, height: int) -> float:
    long_edge = max(width, height)
    if long_edge >= TARGET_LONG:
        return 1.0
    return TARGET_LONG / float(long_edge)


def resize_rgb(rgb: np.ndarray, scale: float) -> np.ndarray:
    if scale <= 1.001:
        return rgb
    height, width = rgb.shape[:2]
    out = cv2.resize(
        rgb,
        (max(1, int(round(width * scale))), max(1, int(round(height * scale)))),
        interpolation=cv2.INTER_LANCZOS4,
    )
    return unsharp(out)


def resize_alpha(alpha: np.ndarray, scale: float) -> np.ndarray:
    if scale <= 1.001:
        return alpha
    height, width = alpha.shape[:2]
    return cv2.resize(
        alpha,
        (max(1, int(round(width * scale))), max(1, int(round(height * scale)))),
        interpolation=cv2.INTER_LANCZOS4,
    )


def unsharp(rgb: np.ndarray, amount: float = 0.32, sigma: float = 0.85) -> np.ndarray:
    """Sharpen weave, but not the white studio edge (that rings into a halo)."""
    src = rgb.astype(np.float32)
    blur = cv2.GaussianBlur(src, (0, 0), sigma)
    luma = blur.mean(axis=2)
    protect = np.clip((luma - 214.0) / 36.0, 0.0, 1.0)
    detail = (src - blur) * (1.0 - protect)[:, :, None]
    return np.clip(src + amount * detail, 0, 255).astype(np.uint8)


def mask_alpha(arr: np.ndarray) -> np.ndarray:
    if arr.ndim == 2:
        return arr.astype(np.float32)
    if arr.shape[2] == 4:
        alpha = arr[:, :, 3].astype(np.float32)
        if (arr[:, :, 3] == 255).mean() > 0.98:
            return arr[:, :, :3].mean(axis=2).astype(np.float32)
        return alpha
    return arr[:, :, :3].mean(axis=2).astype(np.float32)


def feather_alpha(alpha: np.ndarray, erode: bool) -> np.ndarray:
    work = alpha.astype(np.float32)
    if erode:
        kernel = cv2.getStructuringElement(cv2.MORPH_ELLIPSE, (3, 3))
        work = cv2.erode(work, kernel, iterations=1)
    blurred = cv2.GaussianBlur(work, (0, 0), 0.85)
    blurred[blurred < 8] = 0
    return np.clip(blurred, 0, 255)


def should_erode(slug: str, name: str) -> bool:
    if "frame" in name or "shell" in name:
        return False
    if is_swing(slug) and "cushion" not in name:
        return False
    return True


def decontaminate(rgb: np.ndarray, alpha: np.ndarray) -> np.ndarray:
    """Pull black-matte fringe pixels back toward the opaque interior colour."""
    edge = (alpha > 0.04) & (alpha < 0.94)
    interior = alpha > 0.96
    if edge.mean() < 0.0005 or not interior.any():
        return rgb
    if float(rgb[edge].mean()) > float(rgb[interior].mean()) * 0.72:
        return rgb

    cover = (interior.astype(np.uint8) * 255)
    blurred = cv2.GaussianBlur(rgb * interior[:, :, None], (0, 0), 2.2)
    weight = cv2.GaussianBlur(interior.astype(np.float32), (0, 0), 2.2)
    weight = np.clip(weight, 1e-4, None)
    filled = blurred / weight[:, :, None]
    straight = np.clip(rgb / np.clip(alpha, 0.12, 1.0)[:, :, None], 0, 255)
    mixed = np.where(edge[:, :, None], 0.65 * filled + 0.35 * straight, rgb)
    return np.clip(mixed, 0, 255)


def contact_shadow(alpha: np.ndarray) -> np.ndarray:
    height, width = alpha.shape
    obj = (alpha > 0.25).astype(np.float32)
    sigma = max(8.0, min(height, width) * 0.018)
    shadow = cv2.GaussianBlur(obj, (0, 0), sigma)
    shift = max(4, int(round(height * 0.012)))
    moved = np.zeros_like(shadow)
    moved[shift:, :] = shadow[:-shift, :]
    return moved * (1.0 - np.clip(alpha, 0, 1))


def studio_base(arr: np.ndarray) -> np.ndarray:
    rgb = arr[:, :, :3].astype(np.float32)
    alpha = arr[:, :, 3].astype(np.float32) / 255.0
    transparent = float((alpha < 0.02).mean())

    if transparent > 0.08:
        rgb = decontaminate(rgb, alpha)
        shadow = contact_shadow(alpha)
        background = 255.0 - (shadow * 32.0)
        out = rgb * alpha[:, :, None] + background[:, :, None] * (1.0 - alpha[:, :, None])
        return np.clip(out, 0, 255).astype(np.uint8)

    return whiten_border(np.clip(rgb, 0, 255).astype(np.uint8))


def whiten_border(rgb: np.ndarray) -> np.ndarray:
    """Flood near-white pixels that touch the canvas edge to pure #FFFFFF."""
    height, width = rgb.shape[:2]
    white = (
        (rgb[:, :, 0] >= 248)
        & (rgb[:, :, 1] >= 248)
        & (rgb[:, :, 2] >= 248)
        & ((rgb.max(axis=2).astype(np.int16) - rgb.min(axis=2).astype(np.int16)) < 8)
    )
    mask = np.zeros((height, width), np.uint8)
    mask[white] = 255
    flood = mask.copy()
    ff = np.zeros((height + 2, width + 2), np.uint8)
    for x in range(0, width, max(1, width // 40)):
        if flood[0, x] == 255:
            cv2.floodFill(flood, ff, (x, 0), 128)
        if flood[height - 1, x] == 255:
            cv2.floodFill(flood, ff, (x, height - 1), 128)
    for y in range(0, height, max(1, height // 40)):
        if flood[y, 0] == 255:
            cv2.floodFill(flood, ff, (0, y), 128)
        if flood[y, width - 1] == 255:
            cv2.floodFill(flood, ff, (width - 1, y), 128)
    out = rgb.copy()
    out[flood == 128] = (255, 255, 255)
    return out


def recolor_frame_white(rgb: np.ndarray, frame_alpha: np.ndarray | None = None) -> np.ndarray:
    """Shift dark steel toward white metal. The supplied mask only hints; darkness decides."""
    src = rgb.astype(np.float32)
    lum = (0.2126 * src[:, :, 0]) + (0.7152 * src[:, :, 1]) + (0.0722 * src[:, :, 2])
    chroma = src.max(axis=2) - src.min(axis=2)
    dark = ((lum < 72.0) & (chroma < 38.0)).astype(np.uint8) * 255
    kernel = cv2.getStructuringElement(cv2.MORPH_ELLIPSE, (5, 5))
    metal = cv2.dilate(dark, kernel, iterations=1).astype(np.float32) / 255.0
    if frame_alpha is not None and frame_alpha.shape[:2] == metal.shape:
        hinted = np.clip(frame_alpha.astype(np.float32) / 255.0, 0, 1)
        metal = np.maximum(metal, hinted)
    metal = cv2.GaussianBlur(metal, (0, 0), 0.7)
    covered = metal > 0.35
    if not covered.any():
        return rgb.astype(np.uint8)
    lo = float(np.percentile(lum[covered], 6))
    hi = float(np.percentile(lum[covered], 94))
    span = max(hi - lo, 10.0)
    tone = np.clip((lum - lo) / span, 0.0, 1.0)
    shade = 148.0 + (tone * 100.0)
    painted = np.stack([shade * 0.985, shade * 0.992, np.clip(shade * 1.015, 0, 255)], axis=2)
    weight = metal[:, :, None]
    return np.clip(src * (1.0 - weight) + painted * weight, 0, 255).astype(np.uint8)


def restore_mismatched() -> None:
    sofa = os.path.join(ROOT, "sofa-3-seater")
    orig = os.path.join(sofa, "_orig", "front-base.webp")
    live = os.path.join(sofa, "front-base.webp")
    if os.path.isfile(orig):
        shutil.copyfile(orig, live)
        print("restored sofa-3-seater front-base from _orig")

    swing = os.path.join(ROOT, "double-metal-swing")
    cutout = os.path.join(swing, "_orig", "front-base.webp")
    frame_mask = os.path.join(swing, "rebuilt", "front-frame-mask.png")
    if not os.path.isfile(cutout):
        return
    base = load_rgba(cutout)
    studio = studio_base(base)
    save_webp(os.path.join(swing, "front-base.webp"), studio)
    save_webp(os.path.join(swing, "front-base-black-frame.webp"), studio)
    if os.path.isfile(frame_mask):
        white = recolor_frame_white(studio, mask_alpha(load_rgba(frame_mask)))
        save_webp(os.path.join(swing, "front-base-white-frame.webp"), white)
        print("built double-metal-swing black and white frames from the cutout")
    else:
        save_webp(os.path.join(swing, "front-base-white-frame.webp"), studio)
        print("double-metal-swing frame mask missing; white frame copies the cutout")


def promote_frame_masks() -> None:
    for slug in os.listdir(ROOT):
        rebuilt = os.path.join(ROOT, slug, "rebuilt")
        if not os.path.isdir(rebuilt):
            continue
        for name in os.listdir(rebuilt):
            if not name.startswith("front-frame-mask") or not name.endswith(".png"):
                continue
            dest = os.path.join(ROOT, slug, name)
            if not os.path.isfile(dest):
                shutil.copyfile(os.path.join(rebuilt, name), dest)
                print("promoted", slug, name)


def process_dir(directory: str, slug: str) -> None:
    names = [
        name
        for name in os.listdir(directory)
        if name.lower().endswith((".webp", ".png")) and "thumb" not in name and "cover" not in name
    ]
    if not names:
        return

    groups: dict[tuple[int, int], list[str]] = {}
    loaded: dict[str, np.ndarray] = {}
    for name in names:
        path = os.path.join(directory, name)
        arr = load_rgba(path)
        loaded[name] = arr
        groups.setdefault((arr.shape[1], arr.shape[0]), []).append(name)

    for (width, height), group in groups.items():
        scale = scale_for(width, height)
        for name in group:
            path = os.path.join(directory, name)
            arr = loaded[name]
            if name.endswith(".webp"):
                rgb = studio_base(arr)
                rgb = resize_rgb(rgb, scale)
                save_webp(path, rgb)
            else:
                alpha = feather_alpha(resize_alpha(mask_alpha(arr), scale), should_erode(slug, name))
                alpha_u8 = np.clip(alpha, 0, 255).astype(np.uint8)
                rgba = np.dstack(
                    [
                        np.full_like(alpha_u8, 255),
                        np.full_like(alpha_u8, 255),
                        np.full_like(alpha_u8, 255),
                        alpha_u8,
                    ]
                )
                save_png(path, rgba)
        print(f"  {os.path.basename(directory) or slug} {width}x{height} x{scale:.2f} ({len(group)} files)")


def rebuild_bases_from_orig() -> None:
    """Rewrite live base photos from _orig so sharpening does not halo the edge."""
    for slug in sorted(os.listdir(ROOT)):
        orig_dir = os.path.join(ROOT, slug, "_orig")
        live = os.path.join(ROOT, slug)
        if not os.path.isdir(orig_dir):
            continue
        for name in sorted(os.listdir(orig_dir)):
            if not name.endswith(".webp"):
                continue
            arr = load_rgba(os.path.join(orig_dir, name))
            scale = scale_for(arr.shape[1], arr.shape[0])
            rgb = resize_rgb(studio_base(arr), scale)
            save_webp(os.path.join(live, name), rgb)
            print("base", slug, name, rgb.shape[1], rgb.shape[0])
            if slug == "double-metal-swing" and name == "front-base.webp":
                white = resize_rgb(recolor_frame_white(studio_base(arr)), scale)
                save_webp(os.path.join(live, "front-base-white-frame.webp"), white)
                save_webp(os.path.join(live, "front-base-black-frame.webp"), rgb)
                print("base", slug, "front-base-white-frame.webp", white.shape[1], white.shape[0])


def process_all() -> None:
    restore_mismatched()
    promote_frame_masks()
    for slug in sorted(os.listdir(ROOT)):
        folder = os.path.join(ROOT, slug)
        if not os.path.isdir(folder):
            continue
        print("==", slug)
        process_dir(folder, slug)
        rebuilt = os.path.join(folder, "rebuilt")
        if os.path.isdir(rebuilt):
            process_dir(rebuilt, slug)


if __name__ == "__main__":
    rebuild_bases_from_orig()
