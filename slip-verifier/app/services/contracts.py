"""Service contracts (ISP / DIP): focused protocols and immutable value objects."""

from __future__ import annotations

from dataclasses import dataclass, field
from typing import Protocol


class SlipValidationError(ValueError):
    """Raised when uploaded file violates security or format constraints."""


@dataclass(frozen=True)
class ImageInspectionResult:
    mime_type: str
    width: int
    height: int
    aspect_ratio: float
    image_phash: str | None
    looks_like_slip_layout: bool
    warnings: tuple[str, ...] = ()


@dataclass(frozen=True)
class QrExtractionResult:
    found: bool
    raw_payload: str | None = None
    sending_bank_code: str | None = None
    sending_bank_name: str | None = None
    trans_ref: str | None = None
    is_thai_bank_qr: bool = False
    warnings: tuple[str, ...] = ()


@dataclass(frozen=True)
class OcrExtractionResult:
    raw_text: str = ""
    amount: float | None = None
    trans_ref: str | None = None
    sender_name: str | None = None
    sender_bank: str | None = None
    receiver_name: str | None = None
    receiver_account: str | None = None
    transferred_at: str | None = None
    keyword_hits: int = 0
    warnings: tuple[str, ...] = ()


@dataclass(frozen=True)
class ReceiverMatchResult:
    status: str  # matched | mismatch | unreadable | no_accounts | skipped
    matched: bool | None = None
    matched_account: str | None = None
    note: str | None = None


@dataclass(frozen=True)
class SlipVerificationReport:
    status: str  # verified | suspect | rejected
    is_slip: bool
    confidence: float
    amount: float | None = None
    trans_ref: str | None = None
    sender_name: str | None = None
    sender_bank: str | None = None
    receiver_name: str | None = None
    receiver_account: str | None = None
    transferred_at: str | None = None
    image_phash: str | None = None
    note: str = ""
    signals: dict[str, object] = field(default_factory=dict)

    def to_dict(self) -> dict[str, object]:
        return {
            "status": self.status,
            "is_slip": self.is_slip,
            "confidence": round(self.confidence, 2),
            "amount": self.amount,
            "trans_ref": self.trans_ref,
            "sender_name": self.sender_name,
            "sender_bank": self.sender_bank,
            "receiver_name": self.receiver_name,
            "receiver_account": self.receiver_account,
            "transferred_at": self.transferred_at,
            "image_phash": self.image_phash,
            "note": self.note,
            "signals": self.signals,
        }


class ImageGuardProtocol(Protocol):
    """Validates image bytes strictly (JPG/PNG/WEBP <= 5MB) and computes dHash."""

    def inspect(self, raw_bytes: bytes) -> ImageInspectionResult: ...


class QrReaderProtocol(Protocol):
    """Reads Mini-QR payload from slip bytes and parses Thai BOT TLV structure."""

    def extract(self, raw_bytes: bytes) -> QrExtractionResult: ...


class OcrParserProtocol(Protocol):
    """Extracts Thai/English slip text fields (amount, ref, sender, bank)."""

    def extract(self, raw_bytes: bytes) -> OcrExtractionResult: ...


class ReceiverMatcherProtocol(Protocol):
    """Compares parsed slip destination against active hotel bank accounts (Option A: flag suspect)."""

    def match(
        self,
        receiver_name: str | None,
        receiver_account: str | None,
        expected_accounts: list[dict[str, object]] | None,
    ) -> ReceiverMatchResult: ...
