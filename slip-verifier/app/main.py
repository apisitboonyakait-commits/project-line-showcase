"""FastAPI entry point for Aurelia Cove Slip Verifier (internal loopback only)."""

from __future__ import annotations

import asyncio
import json
import logging
import math
from contextlib import asynccontextmanager
from functools import lru_cache

from fastapi import Depends, FastAPI, File, Form, Header, HTTPException, UploadFile, status
from starlette.concurrency import run_in_threadpool

from app.config import Settings
from app.schemas import HealthResponse, SlipVerifyResponse
from app.services.contracts import SlipValidationError
from app.services.image_guard import ImageGuard
from app.services.ocr_parser import ThaiSlipOcrParser, warmup_ocr_engine
from app.services.qr_reader import ThaiSlipQrReader
from app.services.receiver_matcher import ThaiSlipReceiverMatcher
from app.services.slip_verifier import SlipVerifierService

logger = logging.getLogger(__name__)


@lru_cache(maxsize=1)
def get_settings() -> Settings:
    return Settings.from_env()


@lru_cache(maxsize=1)
def _build_verifier(max_file_bytes: int, max_image_pixels: int, min_slip_confidence: float) -> SlipVerifierService:
    return SlipVerifierService(
        image_guard=ImageGuard(
            max_file_bytes=max_file_bytes,
            max_image_pixels=max_image_pixels,
        ),
        qr_reader=ThaiSlipQrReader(),
        ocr_parser=ThaiSlipOcrParser(),
        receiver_matcher=ThaiSlipReceiverMatcher(),
        min_slip_confidence=min_slip_confidence,
    )


def get_verifier(settings: Settings = Depends(get_settings)) -> SlipVerifierService:
    return _build_verifier(
        settings.max_file_bytes,
        settings.max_image_pixels,
        settings.min_slip_confidence,
    )


@asynccontextmanager
async def lifespan(_app: FastAPI):
    get_settings()
    try:
        await asyncio.to_thread(warmup_ocr_engine)
    except Exception:
        logger.warning("OCR warmup failed during startup", exc_info=True)
    yield


def require_internal_token(
    authorization: str | None = Header(default=None),
    settings: Settings = Depends(get_settings),
) -> None:
    if not settings.verify_bearer_token(authorization):
        raise HTTPException(
            status_code=status.HTTP_401_UNAUTHORIZED,
            detail="Unauthorized internal token",
        )


app = FastAPI(
    title="Aurelia Cove Slip Verifier",
    version="1.0.0",
    docs_url=None,
    redoc_url=None,
    lifespan=lifespan,
)


@app.get("/health", response_model=HealthResponse)
async def health() -> HealthResponse:
    return HealthResponse()


@app.post(
    "/verify-slip",
    response_model=SlipVerifyResponse,
    dependencies=[Depends(require_internal_token)],
)
async def verify_slip(
    file: UploadFile = File(...),
    expected_amount: float | None = Form(default=None, gt=0),
    expected_accounts: str | None = Form(default=None),
    settings: Settings = Depends(get_settings),
    verifier: SlipVerifierService = Depends(get_verifier),
) -> SlipVerifyResponse:
    if expected_amount is not None and not math.isfinite(expected_amount):
        raise HTTPException(
            status_code=status.HTTP_422_UNPROCESSABLE_ENTITY,
            detail="expected_amount must be a finite positive number",
        )

    try:
        raw_bytes = await file.read(settings.max_file_bytes + 1)
    finally:
        await file.close()

    if len(raw_bytes) > settings.max_file_bytes:
        limit_mb = max(1, round(settings.max_file_bytes / (1024 * 1024)))
        raise HTTPException(
            status_code=status.HTTP_413_REQUEST_ENTITY_TOO_LARGE,
            detail=f"ไฟล์รูปภาพมีขนาดเกิน {limit_mb}MB",
        )

    parsed_accounts: list[dict[str, object]] | None = None
    if expected_accounts is not None:
        if len(expected_accounts) > 8192:
            raise HTTPException(
                status_code=status.HTTP_422_UNPROCESSABLE_ENTITY,
                detail="expected_accounts payload is too large",
            )
        try:
            loaded = json.loads(expected_accounts)
            if not isinstance(loaded, list):
                raise ValueError("expected_accounts must be a JSON array")
            parsed_accounts = [item for item in loaded if isinstance(item, dict)][:5]
        except (json.JSONDecodeError, ValueError) as exc:
            raise HTTPException(
                status_code=status.HTTP_422_UNPROCESSABLE_ENTITY,
                detail="Invalid expected_accounts JSON",
            ) from exc

    try:
        report = await run_in_threadpool(
            verifier.verify,
            raw_bytes=raw_bytes,
            expected_amount=expected_amount,
            expected_accounts=parsed_accounts,
        )
    except SlipValidationError as exc:
        raise HTTPException(
            status_code=status.HTTP_422_UNPROCESSABLE_ENTITY,
            detail=str(exc),
        ) from exc
    except Exception as exc:
        logger.exception("Slip verification failed")
        raise HTTPException(
            status_code=status.HTTP_500_INTERNAL_SERVER_ERROR,
            detail="เกิดข้อผิดพลาดในการตรวจสอบสลิป",
        ) from exc

    return SlipVerifyResponse(**report.to_dict())
