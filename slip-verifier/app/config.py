"""Configuration loader for Slip Verifier (immutable settings from environment)."""

from __future__ import annotations

import hmac
import os
from dataclasses import dataclass


@dataclass(frozen=True)
class Settings:
    api_token: str
    app_env: str = "local"
    max_file_bytes: int = 5 * 1024 * 1024
    max_image_pixels: int = 25_000_000
    min_slip_confidence: float = 45.0

    def __post_init__(self) -> None:
        if self.max_file_bytes <= 0:
            raise RuntimeError("SLIP_MAX_FILE_BYTES must be positive")
        if self.max_image_pixels <= 0:
            raise RuntimeError("SLIP_MAX_IMAGE_PIXELS must be positive")
        if not (0.0 <= self.min_slip_confidence <= 100.0):
            raise RuntimeError("SLIP_MIN_CONFIDENCE must be between 0 and 100")

    @classmethod
    def from_env(cls) -> Settings:
        app_env = os.getenv("SLIP_ENV", os.getenv("APP_ENV", "local")).strip().lower()
        api_token = os.getenv("SLIP_VERIFIER_TOKEN", "").strip()

        if app_env not in ("local", "development", "test", "testing"):
            if not api_token or api_token == "local-dev-secret":
                raise RuntimeError("SLIP_VERIFIER_TOKEN must be configured to a non-default secret outside local/test")
        elif not api_token:
            api_token = "local-dev-secret"

        return cls(
            api_token=api_token,
            app_env=app_env,
            max_file_bytes=int(os.getenv("SLIP_MAX_FILE_BYTES", str(5 * 1024 * 1024))),
            max_image_pixels=int(os.getenv("SLIP_MAX_IMAGE_PIXELS", "25000000")),
            min_slip_confidence=float(os.getenv("SLIP_MIN_CONFIDENCE", "45.0")),
        )

    def verify_bearer_token(self, authorization_header: str | None) -> bool:
        """Constant-time Bearer token verification (RFC 9110 case-insensitive scheme)."""
        if not authorization_header or not self.api_token:
            return False
        parts = authorization_header.strip().split(None, 1)
        if len(parts) != 2 or parts[0].lower() != "bearer":
            return False
        provided = parts[1].strip()
        if not provided:
            return False
        return hmac.compare_digest(provided.encode("utf-8"), self.api_token.encode("utf-8"))
