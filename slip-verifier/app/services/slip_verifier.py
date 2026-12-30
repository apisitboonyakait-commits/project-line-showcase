"""Orchestrates image inspection, QR decoding, OCR parsing, and receiver matching."""

from __future__ import annotations

from app.services.contracts import (
    ImageGuardProtocol,
    OcrParserProtocol,
    QrReaderProtocol,
    ReceiverMatcherProtocol,
    SlipVerificationReport,
)
from app.services.receiver_matcher import ThaiSlipReceiverMatcher


class SlipVerifierService:
    def __init__(
        self,
        image_guard: ImageGuardProtocol,
        qr_reader: QrReaderProtocol,
        ocr_parser: OcrParserProtocol,
        receiver_matcher: ReceiverMatcherProtocol | None = None,
        min_slip_confidence: float = 45.0,
    ) -> None:
        self._image_guard = image_guard
        self._qr_reader = qr_reader
        self._ocr_parser = ocr_parser
        self._receiver_matcher = receiver_matcher or ThaiSlipReceiverMatcher()
        self._min_slip_confidence = min_slip_confidence

    def verify(
        self,
        raw_bytes: bytes,
        expected_amount: float | None = None,
        expected_accounts: list[dict[str, object]] | None = None,
    ) -> SlipVerificationReport:
        image_info = self._image_guard.inspect(raw_bytes)
        qr_info = self._qr_reader.extract(raw_bytes)
        ocr_info = self._ocr_parser.extract(raw_bytes)

        score = 0.0
        reasons: list[str] = []

        if qr_info.is_thai_bank_qr:
            score += 55.0
            reasons.append("พบ Mini-QR มาตรฐานธนาคารไทย")
        elif qr_info.found:
            score += 20.0
            reasons.append("พบ QR Code แต่ไม่ตรงรูปแบบ Mini-QR ธนาคาร")

        if ocr_info.keyword_hits >= 2:
            score += min(35.0, ocr_info.keyword_hits * 10.0)
            reasons.append(f"พบคำสำคัญสลิปโอนเงิน ({ocr_info.keyword_hits} จุด)")
        elif ocr_info.keyword_hits == 1:
            score += 12.0

        if ocr_info.amount is not None:
            score += 10.0

        if image_info.looks_like_slip_layout:
            score += 10.0
        else:
            reasons.append("สัดส่วนหรือความละเอียดภาพไม่ตรงลักษณะสลิปโอนเงิน")

        confidence = min(100.0, score)
        is_slip = confidence >= self._min_slip_confidence

        base_signals: dict[str, object] = {
            "mime": image_info.mime_type,
            "dimensions": [image_info.width, image_info.height],
            "qr_found": qr_info.found,
            "is_thai_bank_qr": qr_info.is_thai_bank_qr,
            "keyword_hits": ocr_info.keyword_hits,
            "warnings": list(image_info.warnings + qr_info.warnings + ocr_info.warnings),
        }

        if not is_slip:
            return SlipVerificationReport(
                status="rejected",
                is_slip=False,
                confidence=confidence,
                image_phash=image_info.image_phash,
                note="ภาพนี้ไม่เข้าเกณฑ์สลิปโอนเงินธนาคาร (" + (", ".join(reasons) if reasons else "ไม่พบ QR หรือข้อความสลิป") + ")",
                signals=base_signals,
            )

        trans_ref = qr_info.trans_ref if qr_info.is_thai_bank_qr and qr_info.trans_ref else ocr_info.trans_ref
        sender_bank = (
            qr_info.sending_bank_name
            if qr_info.is_thai_bank_qr and qr_info.sending_bank_name
            else ocr_info.sender_bank
        )

        status = "verified" if (qr_info.is_thai_bank_qr or confidence >= 65.0) else "suspect"
        receiver_match = self._receiver_matcher.match(
            receiver_name=ocr_info.receiver_name,
            receiver_account=ocr_info.receiver_account,
            expected_accounts=expected_accounts,
        )
        if receiver_match.note:
            reasons.append(receiver_match.note)
        if receiver_match.status in ("mismatch", "no_accounts"):
            status = "suspect"

        if expected_amount is not None and ocr_info.amount is not None:
            diff = round(ocr_info.amount - expected_amount, 2)
            if diff < 0:
                reasons.append(f"ยอดในสลิป (฿{ocr_info.amount:,.2f}) น้อยกว่ายอดค้าง (฿{expected_amount:,.2f})")
            elif diff > 0:
                reasons.append(f"ยอดในสลิปเกินยอดค้าง ฿{diff:,.2f}")
            else:
                reasons.append(f"ยอดในสลิปตรงกับยอดค้าง (฿{ocr_info.amount:,.2f})")

        base_signals["receiver_match"] = receiver_match.status
        base_signals["receiver_matched_account"] = receiver_match.matched_account

        return SlipVerificationReport(
            status=status,
            is_slip=True,
            confidence=confidence,
            amount=ocr_info.amount,
            trans_ref=trans_ref,
            sender_name=ocr_info.sender_name,
            sender_bank=sender_bank,
            receiver_name=ocr_info.receiver_name,
            receiver_account=ocr_info.receiver_account,
            transferred_at=ocr_info.transferred_at,
            image_phash=image_info.image_phash,
            note=" · ".join(reasons) if reasons else "ผ่านการคัดกรองเบื้องต้น รอแอดมินตรวจสอบ",
            signals=base_signals,
        )
