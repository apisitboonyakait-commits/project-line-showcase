"""Thai/English bank slip OCR reader and structured text parser."""

from __future__ import annotations

import importlib.util
import io
import logging
import re
import threading
from typing import Final

from app.services.contracts import OcrExtractionResult

logger = logging.getLogger(__name__)

SLIP_KEYWORDS: Final[tuple[str, ...]] = (
    "โอนเงินสำเร็จ",
    "รายการสำเร็จ",
    "จำนวนเงิน",
    "รหัสอ้างอิง",
    "เลขที่รายการ",
    "ค่าธรรมเนียม",
    "บาท",
    "พร้อมเพย์",
    "promptpay",
    "transferred",
    "successful",
    "amount",
    "thb",
    "ref",
    "fee",
    "k+",
    "kbank",
    "scb",
    "krungthai",
    "krungsri",
    "bangkok bank",
    "ttb",
)

BANK_NAME_PATTERNS: Final[tuple[tuple[str, re.Pattern[str]], ...]] = (
    ("KBANK", re.compile(r"(?:กสิกร|kasikorn|kbank|k\s*plus|\bk\+)", re.IGNORECASE)),
    ("SCB", re.compile(r"(?:ไทยพาณิชย์|scb|siam\s*commercial)", re.IGNORECASE)),
    ("KTB", re.compile(r"(?:กรุงไทย|krungthai|ktb)", re.IGNORECASE)),
    ("BBL", re.compile(r"(?:กรุงเทพ|bangkok\s*bank|bbl)", re.IGNORECASE)),
    ("BAY", re.compile(r"(?:กรุงศรี|krungsri|bay)", re.IGNORECASE)),
    ("TTB", re.compile(r"(?:ทหารไทย|ttb|tmb)", re.IGNORECASE)),
    ("GSB", re.compile(r"(?:ออมสิน|gsb|mymo)", re.IGNORECASE)),
    ("CIMBT", re.compile(r"(?:ซีไอเอ็มบี|cimb)", re.IGNORECASE)),
    ("UOBT", re.compile(r"(?:ยูโอบี|\buob\b)", re.IGNORECASE)),
    ("GHB", re.compile(r"(?:อาคารสงเคราะห์|\bghb\b)", re.IGNORECASE)),
    ("BAAC", re.compile(r"(?:ธ\.ก\.ส\.|\bbaac\b)", re.IGNORECASE)),
    ("TISCO", re.compile(r"(?:ทิสโก้|\btisco\b)", re.IGNORECASE)),
    ("KKP", re.compile(r"(?:เกียรตินาคิน|\bkkp\b)", re.IGNORECASE)),
    ("LHBANK", re.compile(r"(?:แลนด์แอนด์เฮ้าส์|\blh\s*bank\b)", re.IGNORECASE)),
)

AMOUNT_PATTERNS: Final[tuple[re.Pattern[str], ...]] = (
    re.compile(r"(?:จำนวนเงิน|จำนวน|amount)\s*[:：]?\s*(?:฿|thb)?\s*([0-9]{1,3}(?:,[0-9]{3})*(?:\.[0-9]{1,2})?|[0-9]+(?:\.[0-9]{1,2})?)", re.IGNORECASE),
    re.compile(r"([0-9]{1,3}(?:,[0-9]{3})*\.[0-9]{2}|[0-9]+\.[0-9]{2})\s*(?:บาท|thb)", re.IGNORECASE),
    re.compile(r"(?:฿|thb)\s*([0-9]{1,3}(?:,[0-9]{3})*(?:\.[0-9]{2})?)", re.IGNORECASE),
)

REF_PATTERN: Final[re.Pattern[str]] = re.compile(
    r"(?:รหัสอ้างอิง|เลขที่รายการ|เลขที่อ้างอิง|ref(?:\.|erence)?(?:\s*no\.?)?)\s*[:：#]?\s*([A-Za-z0-9\-]{8,40})",
    re.IGNORECASE,
)

ACCOUNT_PATTERN: Final[re.Pattern[str]] = re.compile(
    r"((?:[xX\*]{2,4}[-\s]?[xX\*\d]{1,2}[-\s]?[xX\*\d]{4,6}[-\s]?[xX\*\d]{1,2})|(?:0[689][xX\*\d][-\s]?[xX\*\d]{3}[-\s]?[xX\*\d]{4}))",
)

SENDER_PATTERN: Final[re.Pattern[str]] = re.compile(
    r"(?:จาก|ผู้โอน|\bfrom\b)\s*[:：]?\s*([^\n\r]{3,80})",
    re.IGNORECASE,
)

RECEIVER_PATTERN: Final[re.Pattern[str]] = re.compile(
    r"(?:ไปยัง|ถึง|ผู้รับ|\bto\b)\s*[:：]?\s*([^\n\r]{3,80})",
    re.IGNORECASE,
)

_EASYOCR_LOCK = threading.Lock()
_EASYOCR_READER: object | None = None


def _get_easyocr_reader() -> object:
    global _EASYOCR_READER
    if _EASYOCR_READER is None:
        with _EASYOCR_LOCK:
            if _EASYOCR_READER is None:
                import easyocr  # type: ignore[import-not-found]

                _EASYOCR_READER = easyocr.Reader(["th", "en"], gpu=False, verbose=False)
    return _EASYOCR_READER


def warmup_ocr_engine() -> None:
    if importlib.util.find_spec("pytesseract") is not None:
        return
    if importlib.util.find_spec("easyocr") is not None:
        _get_easyocr_reader()


class ThaiSlipOcrParser:
    """Extracts text via Tesseract/EasyOCR when installed and parses Thai slip attributes."""

    def extract(self, raw_bytes: bytes) -> OcrExtractionResult:
        warnings: list[str] = []
        raw_text = self._run_ocr_engine(raw_bytes, warnings)
        return self.parse_text(raw_text, tuple(warnings))

    def parse_text(self, raw_text: str, warnings: tuple[str, ...] = ()) -> OcrExtractionResult:
        cleaned = raw_text.strip()
        if not cleaned:
            return OcrExtractionResult(raw_text="", warnings=warnings)

        lowered = cleaned.lower()
        keyword_hits = sum(1 for kw in SLIP_KEYWORDS if kw in lowered)

        amount = self._extract_amount(cleaned)
        trans_ref = self._extract_first_group(REF_PATTERN, cleaned)
        sender_name = self._extract_first_group(SENDER_PATTERN, cleaned)
        receiver_name = self._extract_first_group(RECEIVER_PATTERN, cleaned)
        receiver_account = self._extract_receiver_account(cleaned)
        sender_bank = self._detect_bank(cleaned)

        return OcrExtractionResult(
            raw_text=cleaned,
            amount=amount,
            trans_ref=trans_ref,
            sender_name=sender_name,
            sender_bank=sender_bank,
            receiver_name=receiver_name,
            receiver_account=receiver_account,
            keyword_hits=keyword_hits,
            warnings=warnings,
        )

    @staticmethod
    def _extract_receiver_account(text: str) -> str | None:
        # Prefer masked account appearing after the receiver label (sender account sits above on Thai slips).
        recv_match = RECEIVER_PATTERN.search(text)
        if recv_match:
            after_recv = ACCOUNT_PATTERN.search(text, recv_match.start())
            if after_recv:
                return after_recv.group(1).strip(" :-|")

        matches = ACCOUNT_PATTERN.findall(text)
        return matches[-1].strip(" :-|") if matches else None

    @staticmethod
    def _extract_amount(text: str) -> float | None:
        for pattern in AMOUNT_PATTERNS:
            match = pattern.search(text)
            if not match:
                continue
            raw_num = match.group(1).replace(",", "")
            try:
                val = float(raw_num)
                if 0.0 < val <= 9_999_999.99:
                    return round(val, 2)
            except ValueError:
                continue
        return None

    @staticmethod
    def _extract_first_group(pattern: re.Pattern[str], text: str) -> str | None:
        match = pattern.search(text)
        if not match:
            return None
        value = match.group(1).strip(" :-|")
        return value if value else None

    @staticmethod
    def _detect_bank(text: str) -> str | None:
        for code, pattern in BANK_NAME_PATTERNS:
            if pattern.search(text):
                return code
        return None

    @staticmethod
    def _run_ocr_engine(raw_bytes: bytes, warnings: list[str]) -> str:
        try:
            import pytesseract  # type: ignore[import-not-found]
            from PIL import Image, ImageOps  # type: ignore[import-not-found]

            with Image.open(io.BytesIO(raw_bytes)) as raw_img:
                img = ImageOps.exif_transpose(raw_img)
                text = pytesseract.image_to_string(img, lang="tha+eng")
                if text and text.strip():
                    return text
        except ImportError:
            pass
        except Exception:
            logger.warning("Tesseract OCR failed", exc_info=True)
            warnings.append("Tesseract OCR ไม่สามารถอ่านข้อความได้")

        try:
            import numpy as np  # type: ignore[import-not-found]
            from PIL import Image, ImageOps  # type: ignore[import-not-found]

            with Image.open(io.BytesIO(raw_bytes)) as raw_img:
                rgb = ImageOps.exif_transpose(raw_img).convert("RGB")
                rgb.thumbnail((900, 900), Image.Resampling.LANCZOS)
                arr = np.asarray(rgb)

            reader = _get_easyocr_reader()
            lines = reader.readtext(arr, detail=0)  # type: ignore[attr-defined]
            if lines:
                return "\n".join(str(line) for line in lines)
        except ImportError:
            warnings.append("ยังไม่ได้ติดตั้ง OCR Engine (easyocr/pytesseract)")
        except Exception:
            logger.warning("EasyOCR failed", exc_info=True)
            warnings.append("EasyOCR ไม่สามารถอ่านข้อความได้")

        return ""
