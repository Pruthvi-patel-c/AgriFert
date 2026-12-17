"""AgriFert AI service — FastAPI application.

Exposes the farming assistant used by the PHP frontend:

- GET/POST /health   health + feature flags, no auth required
- POST /v1/chat      AI Farming Assistant conversation

The assistant answers from the bundled trilingual knowledge base
(``app/knowledge.py``). **No third-party API key is required.** If an
OpenAI-compatible provider is configured through ``AI_PROVIDER`` and
``AI_API_KEY`` the service will use it, and it falls back to the knowledge base
whenever the provider is missing or fails.

Authentication uses a shared secret Bearer token that must match
``AI_SERVICE_TOKEN`` in ``agrifert-php/config/config.php``.
"""
from __future__ import annotations

import logging
import time
from pathlib import Path
from typing import Any, Dict, List

import fastapi
import uvicorn
from fastapi import HTTPException, Request

from app import auth
from app import chatbot
from app import config
from app import ratelimit
from app import schemas

_log = logging.getLogger("ai")

app = fastapi.FastAPI(
    title="AgriFert AI Service",
    version="2.0.0",
    docs_url=None,
    redoc_url=None,
)


# ---------------------------------------------------------------------------
# Health
# ---------------------------------------------------------------------------

@app.get("/health")
@app.post("/health")
async def health() -> Dict[str, Any]:
    return {
        "ok": True,
        "service": "agrifert-ai",
        "features": {
            "chat": True,
            "provider": config.AI_PROVIDER,
            "provider_ready": config.using_llm(),
            "knowledge_base": True,
            "api_key_required": False,
            "auth_required": config.AI_REQUIRE_AUTH,
        },
    }


# ---------------------------------------------------------------------------
# Chat
# ---------------------------------------------------------------------------

@app.post("/v1/chat", response_model=schemas.ChatReply)
async def chat(request: Request, body: schemas.ChatRequest) -> schemas.ChatReply:
    auth.require_token(request)

    if not ratelimit.allow("chat:total", config.RATE_LIMIT_CHAT_PER_MINUTE, 60):
        _retry = ratelimit.retry_after("chat:total", 60)
        raise HTTPException(status_code=429, detail=f"Too many requests. Retry after {_retry}s.")

    context: List[dict] = []
    if body.context and getattr(body.context, "products", None):
        context = [
            {
                "id": int(getattr(p, "id", 0)),
                "slug": str(getattr(p, "slug", "")),
                "name_en_txt": str(getattr(p, "name_en_txt", "") or getattr(p, "name", "")),
                "category": str(getattr(p, "category", "")),
                "price": int(getattr(p, "price", 0)),
                "url": str(getattr(p, "url", "")),
            }
            for p in getattr(body.context, "products", [])
            if getattr(p, "slug", "")
        ]

    start = time.time()
    try:
        reply = chatbot.generate_reply(
            message=str(body.message),
            history=list(body.history or []),
            lang=str(body.lang),
            context=context,
        )
    except Exception as exc:  # noqa: BLE001 - best effort
        _log.exception("chat generation failed: %s", exc)
        reply = schemas.ChatReply(
            reply=(
                "Sorry — the assistant could not build a reply right now. "
                "Please try again, or ask your local agricultural officer for urgent help."
            ),
            provider="local",
            mode="error",
            model="",
            language=str(body.lang),
            products=[],
            disclaimer=(
                "This is a general assistant, not a replacement for your local "
                "agricultural officer or a soil test. Confirm all advice before applying it."
            ),
            latency_ms=max(1, int((time.time() - start) * 1000)),
        )

    return reply


# ---------------------------------------------------------------------------
# Entrypoint
# ---------------------------------------------------------------------------

if __name__ == "__main__":
    logging.basicConfig(
        level=logging.WARNING,
        format="%(asctime)s %(levelname)s %(name)s %(message)s",
    )
    uvicorn.run("app.main:app", host="127.0.0.1", port=8000, log_level="warning")
