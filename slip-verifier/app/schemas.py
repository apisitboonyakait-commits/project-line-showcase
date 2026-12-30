"""Strict Pydantic response schemas for FastAPI documentation and validation."""

from __future__ import annotations

from typing import Any

from pydantic import BaseModel, Field


class HealthResponse(BaseModel):
    status: str = "ok"
    service: str = "aurelia-slip-verifier"


class SlipVerifyResponse(BaseModel):
    status: str = Field(..., description="verified | suspect | rejected")
    is_slip: bool
    confidence: float = Field(..., ge=0.0, le=100.0)
    amount: float | None = None
    trans_ref: str | None = None
    sender_name: str | None = None
    sender_bank: str | None = None
    receiver_name: str | None = None
    receiver_account: str | None = None
    transferred_at: str | None = None
    image_phash: str | None = None
    note: str = ""
    signals: dict[str, Any] = Field(default_factory=dict)
