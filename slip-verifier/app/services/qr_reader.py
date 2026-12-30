"""Thai Bank Slip Mini-QR reader and BOT EMVCo TLV parser."""

from __future__ import annotations

import io
import logging
from typing import Final

from app.services.contracts import QrExtractionResult

logger = logging.getLogger(__name__)

THAI_BANK_CODES: Final[dict[str, str]] = {
    "002": "BBL",
    "004": "KBANK",
    "006": "KTB",
    "011": "TTB",
    "014": "SCB",
    "022": "CIMBT",
    "024": "UOBT",
    "025": "BAY",
    "030": "GSB",
    "033": "GHB",
    "034": "BAAC",
    "067": "TISCO",
    "069": "KKP",
    "073": "LHBANK",
}


class ThaiSlipQrReader:
    """Extracts QR payload via OpenCV/pyzbar and decodes Thai BOT Mini-QR TLV fields."""

    def extract(self, raw_bytes: bytes) -> QrExtractionResult:
        warnings: list[str] = []
        raw_payload = self._decode_qr_bytes(raw_bytes, warnings)
        if not raw_payload:
            return QrExtractionResult(found=False, warnings=tuple(warnings))

        return self.parse_bot_qr_payload(raw_payload, tuple(warnings))

    def parse_bot_qr_payload(self, payload: str, warnings: tuple[str, ...] = ()) -> QrExtractionResult:
        """
        Parses Bank of Thailand Mini-QR TLV payload:
        Tag 00 -> nested TLV:
          - Subtag 00: '000001' (Mini-QR API Identifier)
          - Subtag 01: Sending Bank Code (3 digits, e.g. '004' = KBANK, '014' = SCB)
          - Subtag 02: Transaction Reference (trans_ref)
        Tag 51 -> Country code ('TH')
        Tag 91 -> CRC16 checksum
        """
        top_tags = self._parse_tlv(payload.strip())
        if not top_tags:
            return QrExtractionResult(found=True, raw_payload=payload, warnings=warnings)

        nested_raw = top_tags.get("00", "")
        sub_tags = self._parse_tlv(nested_raw) if nested_raw else {}

        api_id = sub_tags.get("00")
        bank_code = sub_tags.get("01")
        trans_ref = sub_tags.get("02")
        country = top_tags.get("51")

        valid_bank_code = bool(bank_code and bank_code.isdigit() and len(bank_code) == 3)
        valid_trans_ref = bool(trans_ref and len(trans_ref) >= 6)

        is_thai_bank_qr = bool(
            valid_bank_code
            and valid_trans_ref
            and (api_id == "000001" or (country == "TH" and bank_code in THAI_BANK_CODES))
        )

        bank_name = THAI_BANK_CODES.get(bank_code or "", bank_code)

        return QrExtractionResult(
            found=True,
            raw_payload=payload,
            sending_bank_code=bank_code,
            sending_bank_name=bank_name,
            trans_ref=trans_ref,
            is_thai_bank_qr=is_thai_bank_qr,
            warnings=warnings,
        )

    @staticmethod
    def _parse_tlv(data: str) -> dict[str, str]:
        tags: dict[str, str] = {}
        idx = 0
        length = len(data)
        while idx + 4 <= length:
            tag = data[idx : idx + 2]
            size_str = data[idx + 2 : idx + 4]
            if not size_str.isdigit():
                break
            size = int(size_str)
            value_start = idx + 4
            value_end = value_start + size
            if value_end > length:
                break
            tags[tag] = data[value_start:value_end]
            idx = value_end
        return tags

    @staticmethod
    def _decode_qr_bytes(raw_bytes: bytes, warnings: list[str]) -> str | None:
        # 1) Try OpenCV QRCodeDetector (no external DLL needed on Windows)
        try:
            import cv2  # type: ignore[import-not-found]
            import numpy as np  # type: ignore[import-not-found]

            arr = np.frombuffer(raw_bytes, dtype=np.uint8)
            mat = cv2.imdecode(arr, cv2.IMREAD_COLOR)
            if mat is not None:
                detector = cv2.QRCodeDetector()
                decoded, _, _ = detector.detectAndDecode(mat)
                if decoded:
                    return str(decoded).strip()
        except ImportError:
            warnings.append("OpenCV ไม่ได้ติดตั้ง — ข้ามการสแกน QR ด้วย OpenCV")
        except Exception:
            logger.warning("OpenCV QR decode failed", exc_info=True)
            warnings.append("OpenCV ไม่สามารถสแกน QR จากภาพนี้ได้")

        try:
            from PIL import Image  # type: ignore[import-not-found]
            from pyzbar.pyzbar import decode as zbar_decode  # type: ignore[import-not-found]

            with Image.open(io.BytesIO(raw_bytes)) as img:
                results = zbar_decode(img)
                if results:
                    return results[0].data.decode("utf-8", errors="ignore").strip()
        except ImportError:
            pass
        except Exception:
            logger.warning("pyzbar QR decode failed", exc_info=True)
            warnings.append("pyzbar ไม่สามารถสแกน QR จากภาพนี้ได้")

        return None
