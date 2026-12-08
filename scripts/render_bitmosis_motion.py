"""Render Bitmosis buy-low / sell-alert motion graphic to MP4."""

from __future__ import annotations

import asyncio
import math
import subprocess
from pathlib import Path

import arabic_reshaper
import edge_tts
import imageio_ffmpeg
from bidi.algorithm import get_display
from moviepy import AudioFileClip
from PIL import Image, ImageDraw, ImageFont

ROOT = Path(__file__).resolve().parents[1]
OUT_DIR = ROOT / "storage" / "app" / "public" / "motion"
AUDIO_DIR = OUT_DIR / "audio"
FRAMES_DIR = OUT_DIR / "frames"
VIDEO_PATH = ROOT / "bitmosis-buy-sell-alert-cloud.mp4"
PUBLIC_VIDEO = OUT_DIR / "bitmosis-buy-sell-alert-cloud.mp4"
ARTIFACT_VIDEO = Path("/opt/cursor/artifacts/bitmosis-buy-sell-alert-cloud.mp4")
# Optional cloud-only path; local Windows renders skip it when missing.

# Male Persian voice (previously Dilara)
VOICE = "fa-IR-FaridNeural"

# Native 1080p keeps Persian text and chart edges sharp in artifacts.
W, H = 1920, 1080
FPS = 30
SCALE = 1.5  # layout scaled from the original 1280x720 design
BG = (12, 16, 22)
PANEL = (18, 24, 34)
LINE = (56, 132, 255)
GRID = (40, 48, 62)
TEXT = (230, 235, 242)
MUTED = (140, 150, 165)
SUCCESS = (34, 170, 110)
DANGER = (220, 70, 70)
ACCENT = (250, 180, 40)
ARROW_DOWN = (220, 90, 90)
ARROW_UP = (40, 180, 120)

PRICE_POINTS = [
    71200, 69800, 67400, 65100, 62800, 60100, 58200, 56100, 54800, 54100, 53850,
    55200, 57100, 59800, 62400, 65100, 68900, 72600, 76100, 79800, 82400, 84100,
]
BUY_INDEX = 10
SELL_INDEX = 20

SCENES = [
    {
        "id": "intro",
        "title": "بیت‌موسیس",
        "line": "کمترین قیمت بخر، با هشدار در نقطه مناسب بفروش.",
        "voice": "با بیت موسیس، بیت کوین را در کمترین قیمت بخر، و با هشدار من در نقطه مناسب بفروش.",
        "seconds": 4.5,
        "reveal": 4,
        "show_buy": False,
        "show_sell": False,
        "arrow": None,
    },
    {
        "id": "drop",
        "title": "قیمت در حال ریزش",
        "line": "جهت حرکت: به سمت کف قیمت",
        "voice": "اول قیمت پایین می‌آید. صبر کن تا به کف برسد.",
        "seconds": 5.0,
        "reveal": BUY_INDEX + 1,
        "show_buy": False,
        "show_sell": False,
        "arrow": "down",
    },
    {
        "id": "buy",
        "title": "خرید در کف",
        "line": "نقطه ورود با هشدار خرید",
        "voice": "اینجا کف قیمت است. هشدار خرید می‌آید و بیت کوین را می‌خری.",
        "seconds": 5.0,
        "reveal": BUY_INDEX + 1,
        "show_buy": True,
        "show_sell": False,
        "arrow": "buy",
    },
    {
        "id": "rise",
        "title": "رشد بعد از ورود",
        "line": "جهت حرکت: رشد قیمت بعد از خرید",
        "voice": "بعد از خرید، قیمت رشد می‌کند. هنوز نگه دار.",
        "seconds": 4.5,
        "reveal": SELL_INDEX,
        "show_buy": True,
        "show_sell": False,
        "arrow": "up",
    },
    {
        "id": "sell",
        "title": "هشدار فروش",
        "line": "نقطه خروج با هشدار فروش",
        "voice": "حالا هشدار فروش می‌آید. در نقطه مناسب بفروش و سودت را قفل کن.",
        "seconds": 5.0,
        "reveal": len(PRICE_POINTS),
        "show_buy": True,
        "show_sell": True,
        "arrow": "sell",
    },
    {
        "id": "done",
        "title": "نتیجه",
        "line": "خرید در کف ← رشد ← فروش با هشدار",
        "voice": "با بیت موسیس، کمترین قیمت را شکار کن و با هشدار من در زمان درست خارج شو.",
        "seconds": 5.0,
        "reveal": len(PRICE_POINTS),
        "show_buy": True,
        "show_sell": True,
        "arrow": "flow",
    },
]


def fa(text: str) -> str:
    """Shape Persian text for PIL.

    Linux/Noto: reshape alone is correct.
    Windows GDI fonts often also need bidi reordering via get_display.
    """
    reshaped = arabic_reshaper.reshape(text)
    if Path("/usr/share/fonts/truetype/noto/NotoSansArabic-Regular.ttf").exists():
        return reshaped
    return get_display(reshaped)


def find_font(size: int, bold: bool = False) -> ImageFont.FreeTypeFont | ImageFont.ImageFont:
    if bold:
        candidates = [
            # Cloud Linux (Noto Arabic family — clear Persian glyphs)
            "/usr/share/fonts/truetype/noto/NotoSansArabic-Bold.ttf",
            "/usr/share/fonts/truetype/noto/NotoNaskhArabic-Bold.ttf",
            "/usr/share/fonts/truetype/noto/NotoKufiArabic-Bold.ttf",
            # Local Windows
            r"C:\Windows\Fonts\BTitrBd.ttf",
            r"C:\Windows\Fonts\BNazanin.ttf",
            r"C:\Windows\Fonts\BYekan.ttf",
            r"C:\Windows\Fonts\BMitraBd.ttf",
        ]
    else:
        candidates = [
            "/usr/share/fonts/truetype/noto/NotoSansArabic-Regular.ttf",
            "/usr/share/fonts/truetype/noto/NotoNaskhArabic-Regular.ttf",
            "/usr/share/fonts/truetype/noto/NotoKufiArabic-Regular.ttf",
            r"C:\Windows\Fonts\BNazanin.ttf",
            r"C:\Windows\Fonts\BYekan.ttf",
            r"C:\Windows\Fonts\BMitra.ttf",
            r"C:\Windows\Fonts\BLotus.ttf",
            r"C:\Windows\Fonts\tahoma.ttf",
        ]
    for path in candidates:
        if Path(path).exists():
            return ImageFont.truetype(path, size=size)
    return ImageFont.load_default()


def format_usd(value: float) -> str:
    # Digits only: Noto Arabic fonts lack Latin glyphs like "$" / "USD".
    return f"{int(value):,}"


def text_width(draw: ImageDraw.ImageDraw, text: str, font: ImageFont.ImageFont) -> int:
    box = draw.textbbox((0, 0), text, font=font)
    return box[2] - box[0]


def draw_rtl(
    draw: ImageDraw.ImageDraw,
    text: str,
    right: int,
    y: int,
    font: ImageFont.ImageFont,
    fill,
) -> None:
    shaped = fa(text)
    w = text_width(draw, shaped, font)
    draw.text((right - w, y), shaped, font=font, fill=fill)


def draw_rounded_rect(draw: ImageDraw.ImageDraw, box, fill, radius=10):
    draw.rounded_rectangle(box, radius=radius, fill=fill)


def draw_arrow(
    draw: ImageDraw.ImageDraw,
    start: tuple[float, float],
    end: tuple[float, float],
    color,
    width: int = 6,
    head: int = 18,
) -> None:
    x1, y1 = start
    x2, y2 = end
    draw.line((x1, y1, x2, y2), fill=color, width=width)
    angle = math.atan2(y2 - y1, x2 - x1)
    left = (
        x2 - head * math.cos(angle - math.pi / 6),
        y2 - head * math.sin(angle - math.pi / 6),
    )
    right = (
        x2 - head * math.cos(angle + math.pi / 6),
        y2 - head * math.sin(angle + math.pi / 6),
    )
    draw.polygon([(x2, y2), left, right], fill=color)


def chart_geometry(reveal: int):
    pad = {
        "l": int(90 * SCALE),
        "r": int(40 * SCALE),
        "t": int(180 * SCALE),
        "b": int(100 * SCALE),
    }
    plot_w = W - pad["l"] - pad["r"]
    plot_h = H - pad["t"] - pad["b"]
    count = max(1, min(reveal, len(PRICE_POINTS)))
    points = PRICE_POINTS[:count]
    mn = min(PRICE_POINTS) - 900
    mx = max(PRICE_POINTS) + 900

    def x_at(i: int) -> float:
        return pad["l"] + (i / max(len(PRICE_POINTS) - 1, 1)) * plot_w

    def y_at(v: float) -> float:
        return pad["t"] + ((mx - v) / max(mx - mn, 1)) * plot_h

    coords = [(x_at(i), y_at(v), v) for i, v in enumerate(points)]
    buy = (x_at(BUY_INDEX), y_at(PRICE_POINTS[BUY_INDEX]), PRICE_POINTS[BUY_INDEX])
    sell = (x_at(SELL_INDEX), y_at(PRICE_POINTS[SELL_INDEX]), PRICE_POINTS[SELL_INDEX])
    ticks = [mn + 900, (mn + mx) / 2, mx - 900]
    return coords, buy, sell, ticks, y_at, pad



def draw_entry_exit_callout(draw, kind, point, pad, font_arrow):
    """Badge above the marker, or left+horizontal when near the plot top."""
    x, y, _ = point
    color = SUCCESS if kind == "buy" else DANGER
    badge = fa("ورود از اینجا" if kind == "buy" else "خروج از اینجا")
    tw = text_width(draw, badge, font_arrow)
    half_h = int(18 * SCALE)
    pad_x = int(12 * SCALE)
    gap = int(28 * SCALE)
    desired_by = y - int((90 if kind == "buy" else 70) * SCALE)
    min_by = pad["t"] + half_h + int(8 * SCALE)
    room_above = desired_by >= min_by + int(24 * SCALE)
    if room_above:
        bx = max(pad["l"] + int(8 * SCALE), x - tw - int(50 * SCALE))
        by = desired_by
        draw_rounded_rect(
            draw,
            (bx, by - half_h, bx + tw + pad_x * 2, by + half_h),
            color,
            int(8 * SCALE),
        )
        draw.text((bx + pad_x, by - int(14 * SCALE)), badge, font=font_arrow, fill=(255, 255, 255))
        draw_arrow(
            draw,
            (bx + tw / 2 + pad_x, by + half_h + int(4 * SCALE)),
            (x - int(10 * SCALE), y - int(18 * SCALE)),
            color,
            width=int(6 * SCALE),
            head=int(18 * SCALE),
        )
    else:
        # Keep a shaft longer than the arrowhead so the tip never lands on the badge.
        head = int(18 * SCALE)
        start_inset = int(10 * SCALE)
        end_inset = int(22 * SCALE)
        min_shaft = head * 2 + int(20 * SCALE)
        badge_w = tw + pad_x * 2
        bx = max(
            pad["l"] + int(8 * SCALE),
            x - badge_w - start_inset - min_shaft - end_inset,
        )
        by = y
        draw_rounded_rect(
            draw,
            (bx, by - half_h, bx + badge_w, by + half_h),
            color,
            int(8 * SCALE),
        )
        draw.text((bx + pad_x, by - int(14 * SCALE)), badge, font=font_arrow, fill=(255, 255, 255))
        draw_arrow(
            draw,
            (bx + badge_w + start_inset, y),
            (x - end_inset, y),
            color,
            width=int(6 * SCALE),
            head=head,
        )


def draw_direction_arrows(
    draw: ImageDraw.ImageDraw,
    scene: dict,
    coords,
    buy,
    sell,
    pad,
    font_arrow: ImageFont.ImageFont,
):
    kind = scene.get("arrow")
    if not kind or len(coords) < 2:
        return

    if kind == "down":
        a = coords[max(0, len(coords) // 4)]
        b = coords[min(len(coords) - 1, (len(coords) * 3) // 4)]
        draw_arrow(
            draw,
            (a[0], a[1] - int(8 * SCALE)),
            (b[0], b[1] + int(8 * SCALE)),
            ARROW_DOWN,
            width=int(7 * SCALE),
            head=int(22 * SCALE),
        )
        shaped = fa("ریزش قیمت")
        tw = text_width(draw, shaped, font_arrow)
        draw.text((b[0] - tw / 2, b[1] + int(18 * SCALE)), shaped, font=font_arrow, fill=ARROW_DOWN)
        draw_arrow(
            draw,
            (W - int(90 * SCALE), pad["t"] + int(30 * SCALE)),
            (W - int(90 * SCALE), H - pad["b"] - int(40 * SCALE)),
            ARROW_DOWN,
            width=int(8 * SCALE),
            head=int(24 * SCALE),
        )

    elif kind == "buy":
        draw_entry_exit_callout(draw, "buy", buy, pad, font_arrow)


    elif kind == "up":
        start_i = max(BUY_INDEX, 0)
        if len(coords) > start_i + 2:
            a = coords[start_i]
            b = coords[-1]
            draw_arrow(
                draw,
                (a[0] + int(10 * SCALE), a[1] - int(6 * SCALE)),
                (b[0] - int(8 * SCALE), b[1] + int(4 * SCALE)),
                ARROW_UP,
                width=int(7 * SCALE),
                head=int(22 * SCALE),
            )
        draw_arrow(
            draw,
            (W - int(90 * SCALE), H - pad["b"] - int(40 * SCALE)),
            (W - int(90 * SCALE), pad["t"] + int(30 * SCALE)),
            ARROW_UP,
            width=int(8 * SCALE),
            head=int(24 * SCALE),
        )
        shaped = fa("رشد قیمت")
        tw = text_width(draw, shaped, font_arrow)
        draw.text(
            (W - int(100 * SCALE) - tw, pad["t"] + int(36 * SCALE)),
            shaped,
            font=font_arrow,
            fill=ARROW_UP,
        )

    elif kind == "sell":
        draw_entry_exit_callout(draw, "sell", sell, pad, font_arrow)


    elif kind == "flow":
        # Summary row at the top of the plot, clear of footer buy/sell prices.
        y = pad["t"] + int(28 * SCALE)
        centers = [int(W * 0.22), int(W * 0.50), int(W * 0.78)]
        labels = ["خرید در کف", "رشد", "فروش با هشدار"]
        colors = [SUCCESS, ARROW_UP, DANGER]
        half_h = int(20 * SCALE)
        pad_x = int(14 * SCALE)
        widths = []
        for x, label, color in zip(centers, labels, colors):
            shaped = fa(label)
            tw = text_width(draw, shaped, font_arrow)
            widths.append(tw)
            draw_rounded_rect(
                draw,
                (x - tw / 2 - pad_x, y - half_h, x + tw / 2 + pad_x, y + half_h),
                color,
                int(8 * SCALE),
            )
            draw.text((x - tw / 2, y - int(14 * SCALE)), shaped, font=font_arrow, fill=(255, 255, 255))
        for i in range(len(centers) - 1):
            start_x = centers[i] + widths[i] / 2 + pad_x + int(10 * SCALE)
            end_x = centers[i + 1] - widths[i + 1] / 2 - pad_x - int(10 * SCALE)
            if end_x > start_x + int(20 * SCALE):
                draw_arrow(
                    draw,
                    (start_x, y),
                    (end_x, y),
                    ACCENT,
                    width=int(5 * SCALE),
                    head=int(16 * SCALE),
                )


def render_frame(
    scene: dict,
    reveal: int,
    pulse: bool,
    font_brand: ImageFont.ImageFont,
    font_title: ImageFont.ImageFont,
    font_body: ImageFont.ImageFont,
    font_small: ImageFont.ImageFont,
    font_badge: ImageFont.ImageFont,
    font_arrow: ImageFont.ImageFont,
) -> Image.Image:
    img = Image.new("RGB", (W, H), BG)
    draw = ImageDraw.Draw(img)

    # Cloud badge (so local vs cloud versions are visually distinct)
    cloud_label = fa("رندر فضای ابری")
    cw = text_width(draw, cloud_label, font_small)
    pad_x = int(48 * SCALE)
    draw_rounded_rect(
        draw,
        (pad_x, int(28 * SCALE), pad_x + cw + int(28 * SCALE), int(58 * SCALE)),
        (28, 70, 120),
        int(8 * SCALE),
    )
    draw.text((pad_x + int(14 * SCALE), int(32 * SCALE)), cloud_label, font=font_small, fill=(255, 255, 255))

    # RTL header
    draw_rtl(draw, "بیت‌موسیس", W - pad_x, int(28 * SCALE), font_brand, ACCENT)
    draw_rtl(draw, scene["title"], W - pad_x, int(88 * SCALE), font_title, TEXT)
    draw_rtl(draw, scene["line"], W - pad_x, int(132 * SCALE), font_body, MUTED)

    # panel
    draw_rounded_rect(
        draw,
        (int(36 * SCALE), int(168 * SCALE), W - int(36 * SCALE), H - int(36 * SCALE)),
        PANEL,
        radius=int(16 * SCALE),
    )

    coords, buy, sell, ticks, y_at, pad = chart_geometry(reveal)

    for v in ticks:
        y = y_at(v)
        draw.line((pad["l"], y, W - pad["r"], y), fill=GRID, width=1)
        draw.text((28, y - 8), format_usd(v), font=font_small, fill=MUTED)

    if len(coords) >= 2:
        area = [(c[0], c[1]) for c in coords] + [
            (coords[-1][0], H - pad["b"]),
            (coords[0][0], H - pad["b"]),
        ]
        draw.polygon(area, fill=(28, 42, 68))
        draw.line([(c[0], c[1]) for c in coords], fill=LINE, width=6, joint="curve")
        lx, ly, _ = coords[-1]
        r = 9
        draw.ellipse((lx - r, ly - r, lx + r, ly + r), fill=LINE)

    def marker(x, y, value, label, color, show_price: bool = True):
        draw.line((x, pad["t"], x, H - pad["b"]), fill=color, width=2)
        pr = int((11 if pulse else 8) * SCALE)
        draw.ellipse((x - pr, y - pr, x + pr, y + pr), fill=color)
        if label:
            shaped = fa(label)
            tw = text_width(draw, shaped, font_badge)
            bw = max(int(120 * SCALE), tw + int(24 * SCALE))
            top = int(52 * SCALE)
            draw_rounded_rect(
                draw,
                (x - bw / 2, y - top, x + bw / 2, y - top + int(30 * SCALE)),
                color,
                int(8 * SCALE),
            )
            draw.text((x - tw / 2, y - top + int(4 * SCALE)), shaped, font=font_badge, fill=(255, 255, 255))
        if show_price:
            price = format_usd(value)
            pw = text_width(draw, price, font_small)
            draw.text((x - pw / 2, y + int(18 * SCALE)), price, font=font_small, fill=color)

    if scene["show_buy"]:
        buy_label = "" if scene.get("arrow") in {"buy", "flow"} else "خرید در کف"
        marker(buy[0], buy[1], buy[2], buy_label, SUCCESS)
    if scene["show_sell"]:
        sell_label = "" if scene.get("arrow") in {"sell", "flow"} else "هشدار فروش"
        marker(sell[0], sell[1], sell[2], sell_label, DANGER)

    draw_direction_arrows(draw, scene, coords, buy, sell, pad, font_arrow)

    # Footer stats stay off the flow scene so they never cover marker prices;
    # trade prices remain visible on the buy/sell markers themselves.
    if scene.get("arrow") != "flow":
        buy_p = PRICE_POINTS[BUY_INDEX]
        sell_p = PRICE_POINTS[SELL_INDEX]
        profit = (sell_p - buy_p) / buy_p * 100
        fy = H - int(70 * SCALE)
        draw_rtl(draw, f"خرید: {format_usd(buy_p)}", W - int(56 * SCALE), fy, font_small, SUCCESS)
        draw_rtl(draw, f"فروش: {format_usd(sell_p)}", W - int(320 * SCALE), fy, font_small, DANGER)
        draw_rtl(draw, f"اختلاف نمونه: +{profit:.1f}%", W - int(560 * SCALE), fy, font_small, ACCENT)

    return img


async def synthesize_audio() -> list[Path]:
    AUDIO_DIR.mkdir(parents=True, exist_ok=True)
    paths: list[Path] = []
    for scene in SCENES:
        path = AUDIO_DIR / f"{scene['id']}.mp3"
        communicate = edge_tts.Communicate(scene["voice"], VOICE)
        await communicate.save(str(path))
        paths.append(path)
        print(f"audio {scene['id']} -> {path.name} ({VOICE})")
    return paths


def build_video(audio_paths: list[Path]) -> Path:
    OUT_DIR.mkdir(parents=True, exist_ok=True)
    if FRAMES_DIR.exists():
        for old in FRAMES_DIR.glob("*.png"):
            old.unlink()
    FRAMES_DIR.mkdir(parents=True, exist_ok=True)

    font_brand = find_font(int(44 * SCALE), bold=True)
    font_title = find_font(int(32 * SCALE), bold=True)
    font_body = find_font(int(24 * SCALE))
    font_small = find_font(int(20 * SCALE))
    font_badge = find_font(int(20 * SCALE), bold=True)
    font_arrow = find_font(int(22 * SCALE), bold=True)

    # Drive each scene length from real narration duration (never clip speech).
    audio_clips = [AudioFileClip(str(p)) for p in audio_paths]
    for scene, ac in zip(SCENES, audio_clips):
        scene["seconds"] = max(float(scene["seconds"]), float(ac.duration) + 0.35)
        print(f"audio sync {scene['id']}: speech={ac.duration:.2f}s -> scene={scene['seconds']:.2f}s")

    reveal = 1
    frame_i = 0

    for scene in SCENES:
        n_frames = max(1, int(round(scene["seconds"] * FPS)))
        target = scene["reveal"]
        start_reveal = reveal
        for f in range(n_frames):
            t = f / max(n_frames - 1, 1)
            eased = 1 - (1 - t) ** 2
            current = int(round(start_reveal + (target - start_reveal) * eased))
            current = max(1, min(current, target))
            pulse = (f // 8) % 2 == 0
            img = render_frame(
                scene,
                current,
                pulse and (scene["show_buy"] or scene["show_sell"]),
                font_brand,
                font_title,
                font_body,
                font_small,
                font_badge,
                font_arrow,
            )
            path = FRAMES_DIR / f"frame_{frame_i:05d}.png"
            # PNG compress_level=1 keeps encode input sharp and speeds disk IO.
            img.save(path, compress_level=1)
            frame_i += 1
        reveal = target
        print(f"scene {scene['id']}: {n_frames} frames, reveal={reveal}, arrow={scene.get('arrow')}")

    ffmpeg = imageio_ffmpeg.get_ffmpeg_exe()
    PUBLIC_VIDEO.parent.mkdir(parents=True, exist_ok=True)

    # Build a continuous narration track with ffmpeg (pad each clip to scene length).
    concat_list = OUT_DIR / "audio_concat.txt"
    padded_paths: list[Path] = []
    for scene, src in zip(SCENES, audio_paths):
        padded = OUT_DIR / f"{scene['id']}_padded.wav"
        # apad + trim keeps full speech and fills remaining scene time with silence.
        subprocess.run(
            [
                ffmpeg,
                "-y",
                "-i",
                str(src),
                "-af",
                f"apad=whole_dur={scene['seconds']}",
                "-t",
                str(scene["seconds"]),
                "-ar",
                "44100",
                "-ac",
                "2",
                str(padded),
            ],
            check=True,
            stdout=subprocess.DEVNULL,
            stderr=subprocess.DEVNULL,
        )
        padded_paths.append(padded)
    concat_list.write_text(
        "".join(f"file '{p.resolve()}'\n" for p in padded_paths),
        encoding="utf-8",
    )
    audio_path = OUT_DIR / "narration.wav"
    subprocess.run(
        [
            ffmpeg,
            "-y",
            "-f",
            "concat",
            "-safe",
            "0",
            "-i",
            str(concat_list),
            "-c",
            "copy",
            str(audio_path),
        ],
        check=True,
        stdout=subprocess.DEVNULL,
        stderr=subprocess.DEVNULL,
    )

    # Encode outside MoviePy so CRF/x264 tune actually stick for sharp UI text.
    cmd = [
        ffmpeg,
        "-y",
        "-framerate",
        str(FPS),
        "-i",
        str(FRAMES_DIR / "frame_%05d.png"),
        "-i",
        str(audio_path),
        "-c:v",
        "libx264",
        "-preset",
        "slow",
        "-tune",
        "animation",
        "-crf",
        "12",
        "-pix_fmt",
        "yuv420p",
        "-x264-params",
        "aq-mode=3:aq-strength=1.3:deblock=-2,-2:psy-rd=1.2,0.2",
        "-c:a",
        "aac",
        "-b:a",
        "192k",
        "-shortest",
        "-movflags",
        "+faststart",
        str(PUBLIC_VIDEO),
    ]
    print("ffmpeg:", " ".join(cmd))
    subprocess.run(cmd, check=True)

    data = PUBLIC_VIDEO.read_bytes()
    VIDEO_PATH.write_bytes(data)
    # Cloud artifact path is optional so local Windows renders still succeed.
    try:
        if ARTIFACT_VIDEO.parent.exists() or ARTIFACT_VIDEO.parent.parent.exists():
            ARTIFACT_VIDEO.parent.mkdir(parents=True, exist_ok=True)
            ARTIFACT_VIDEO.write_bytes(data)
            print("artifact:", ARTIFACT_VIDEO, "bytes", len(data))
    except OSError as exc:
        print("skip artifact copy:", exc)

    for ac in audio_clips:
        ac.close()
    return VIDEO_PATH


def main() -> None:
    print("voice:", VOICE)
    print("ffmpeg:", imageio_ffmpeg.get_ffmpeg_exe())
    audio_paths = asyncio.run(synthesize_audio())
    path = build_video(audio_paths)
    print("VIDEO:", path)
    print("SIZE_MB:", round(path.stat().st_size / (1024 * 1024), 2))


if __name__ == "__main__":
    main()
