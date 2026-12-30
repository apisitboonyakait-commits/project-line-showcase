"""File security inspection (magic bytes, size, bomb guard, 64-bit dHash)."""

from __future__ import annotations

import io
import struct
from typing import Final

from app.services.contracts import ImageInspectionResult, SlipValidationError

ALLOWED_SIGNATURES: Final[tuple[tuple[str, bytes], ...]] = (
    ("image/jpeg", b"\xff\xd8\xff"),
    ("image/png", b"\x89PNG\r\n\x1a\n"),
)


class ImageGuard:
    """Validates uploaded bytes strictly in-memory."""

    def __init__(self, max_file_bytes: int = 5 * 1024 * 1024, max_image_pixels: int = 25_000_000) -> None:
        self._max_file_bytes = max_file_bytes
        self._max_image_pixels = max_image_pixels
        try:
            from PIL import Image  # type: ignore[import-not-found]

            Image.MAX_IMAGE_PIXELS = max_image_pixels
        except ImportError:
            pass

    def detect_mime_from_magic_bytes(self, raw_bytes: bytes) -> str:
        if not raw_bytes:
            raise SlipValidationError("ไฟล์ภาพว่างเปล่า")

        if len(raw_bytes) > self._max_file_bytes:
            limit_mb = max(1, round(self._max_file_bytes / (1024 * 1024)))
            raise SlipValidationError(f"ขนาดไฟล์เกิน {limit_mb}MB ที่กำหนด")

        if raw_bytes.startswith((b"GIF87a", b"GIF89a")):
            raise SlipValidationError("ไม่รองรับไฟล์ GIF อนุญาตเฉพาะ JPG, PNG, WEBP เท่านั้น")

        for mime, signature in ALLOWED_SIGNATURES:
            if raw_bytes.startswith(signature):
                return mime

        if len(raw_bytes) >= 12 and raw_bytes[:4] == b"RIFF" and raw_bytes[8:12] == b"WEBP":
            return "image/webp"

        raise SlipValidationError("ชนิดไฟล์ไม่ถูกต้อง อนุญาตเฉพาะภาพ JPG, PNG หรือ WEBP เท่านั้น")

    def inspect(self, raw_bytes: bytes) -> ImageInspectionResult:
        mime_type = self.detect_mime_from_magic_bytes(raw_bytes)
        warnings: list[str] = []

        try:
            from PIL import Image, ImageOps  # type: ignore[import-not-found]

            with Image.open(io.BytesIO(raw_bytes)) as verified:
                verified.verify()

            with Image.open(io.BytesIO(raw_bytes)) as raw_img:
                img = ImageOps.exif_transpose(raw_img)
                width, height = img.size
                if width * height > self._max_image_pixels:
                    raise SlipValidationError("ความละเอียดภาพเกินขีดจำกัดความปลอดภัย")
                dhash_hex = self._compute_dhash_pillow(img, Image.Resampling.LANCZOS)
        except SlipValidationError:
            raise
        except ImportError:
            width, height = self._read_dimensions_fallback(raw_bytes, mime_type)
            dhash_hex = None
            warnings.append("Pillow ไม่ได้ติดตั้ง — ข้ามการคำนวณ dHash")
        except Exception as exc:
            raise SlipValidationError("ไม่สามารถถอดรหัสภาพได้ ไฟล์อาจเสียหายหรือไม่ใช่รูปภาพจริง") from exc

        aspect_ratio = (height / width) if width > 0 else 0.0
        looks_like_slip = width >= 200 and height >= 250 and 0.85 <= aspect_ratio <= 2.8

        return ImageInspectionResult(
            mime_type=mime_type,
            width=width,
            height=height,
            aspect_ratio=round(aspect_ratio, 3),
            image_phash=dhash_hex,
            looks_like_slip_layout=looks_like_slip,
            warnings=tuple(warnings),
        )

    @staticmethod
    def _compute_dhash_pillow(img: object, resampling: object) -> str:
        """Computes a 64-bit difference hash (16 hex chars) matching Laravel hammingDistanceHex."""
        grayscale = img.convert("L").resize((9, 8), resampling)  # type: ignore[attr-defined]
        pixels = list(grayscale.getdata())

        bits = 0
        for row in range(8):
            offset = row * 9
            for col in range(8):
                bits = (bits << 1) | (1 if pixels[offset + col] > pixels[offset + col + 1] else 0)

        return f"{bits:016x}"

    @staticmethod
    def _read_dimensions_fallback(raw_bytes: bytes, mime_type: str) -> tuple[int, int]:
        if mime_type == "image/png" and len(raw_bytes) >= 24:
            width, height = struct.unpack(">II", raw_bytes[16:24])
            return int(width), int(height)
        return 0, 0
