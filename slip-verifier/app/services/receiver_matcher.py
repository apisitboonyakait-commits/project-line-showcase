"""Verifies slip destination (receiver_name / receiver_account) against hotel bank accounts."""

from __future__ import annotations

import re
from difflib import SequenceMatcher

from app.services.contracts import ReceiverMatchResult

_TITLE_PREFIXES = (
    "นางสาว",
    "นาง",
    "นาย",
    "น.ส.",
    "บจก.",
    "บริษัท",
    "หจก.",
    "mr.",
    "mrs.",
    "ms.",
    "miss",
)

_TITLE_SUFFIXES = (
    "co., ltd.",
    "co.,ltd.",
    "co. ltd.",
    "ltd.",
    "(มหาชน)",
    "จำกัด",
)


class ThaiSlipReceiverMatcher:
    """
    Matches masked Thai bank slip accounts (e.g., xxx-x-x1234-x) and normalized names
    against active hotel bank accounts without hard-rejecting blurry OCR.
    """

    def match(
        self,
        receiver_name: str | None,
        receiver_account: str | None,
        expected_accounts: list[dict[str, object]] | None,
    ) -> ReceiverMatchResult:
        if expected_accounts is None:
            return ReceiverMatchResult(status="skipped", matched=None)

        if len(expected_accounts) == 0:
            return ReceiverMatchResult(
                status="no_accounts",
                matched=False,
                note="ยังไม่ได้ตั้งค่าบัญชีรับโอนของโรงแรม — ไม่สามารถเทียบปลายทางได้ กรุณาตรวจด้วยตนเอง",
            )

        clean_acc_digits = self._extract_digits(receiver_account)
        clean_name = self._normalize_name(receiver_name)

        if len(clean_acc_digits) < 4 and clean_name == "":
            return ReceiverMatchResult(
                status="unreadable",
                matched=None,
                note="ไม่สามารถอ่านชื่อหรือเลขบัญชีปลายทางจากสลิปได้ กรุณาตรวจสอบด้วยตนเอง",
            )

        for account in expected_accounts:
            exp_digits = self._extract_digits(str(account.get("account_digits") or account.get("account_number") or ""))
            exp_th = self._normalize_name(str(account.get("account_name_th") or ""))
            exp_en = self._normalize_name(str(account.get("account_name_en") or ""))
            label = f"{account.get('bank_name') or ''} {account.get('account_number') or ''}".strip()

            digits_ok = len(clean_acc_digits) >= 4 and exp_digits != "" and (clean_acc_digits in exp_digits)
            name_ok = clean_name != "" and (
                self._names_similar(clean_name, exp_th) or self._names_similar(clean_name, exp_en)
            )

            if digits_ok or name_ok:
                return ReceiverMatchResult(
                    status="matched",
                    matched=True,
                    matched_account=label or None,
                    note=f"บัญชีปลายทางตรงกับบัญชีโรงแรม ({label})" if label else "บัญชีปลายทางตรงกับบัญชีโรงแรม",
                )

        return ReceiverMatchResult(
            status="mismatch",
            matched=False,
            note="บัญชีปลายทางบนสลิปไม่ตรงกับบัญชีรับโอนของโรงแรม กรุณาตรวจสอบก่อนอนุมัติ",
        )

    @staticmethod
    def _extract_digits(value: str | None) -> str:
        if not value:
            return ""
        return re.sub(r"\D+", "", value)

    @staticmethod
    def _normalize_name(value: str | None) -> str:
        if not value:
            return ""
        text = value.strip().lower()
        for prefix in _TITLE_PREFIXES:
            if text.startswith(prefix):
                text = text[len(prefix) :].strip()
        for suffix in _TITLE_SUFFIXES:
            if text.endswith(suffix):
                text = text[: -len(suffix)].strip()
        return re.sub(r"[^a-z0-9\u0E00-\u0E7F]+", "", text)

    @staticmethod
    def _names_similar(actual: str, expected: str) -> bool:
        if not actual or not expected:
            return False
        if actual == expected:
            return True
        shorter = min(len(actual), len(expected))
        longer = max(len(actual), len(expected))
        if shorter >= 6 and (shorter / longer) >= 0.5 and (actual in expected or expected in actual):
            return True
        return SequenceMatcher(None, actual, expected).ratio() >= 0.68
