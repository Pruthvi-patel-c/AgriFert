"""Shared-secret authentication between PHP and the Python AI service."""

from __future__ import annotations

import hmac

from fastapi import HTTPException, Request

from . import config


def require_token(request: Request) -> None:
    """Reject any request that does not carry the shared Bearer token.

    The token is compared with hmac.compare_digest so the check itself is
    not vulnerable to timing attacks. The value never leaves the server.
    """
    if not config.AI_REQUIRE_AUTH:
        return

    header = request.headers.get("authorization", "")
    token = ""
    if header[:7].lower() == "bearer ":
        token = header[7:].strip()
    if not token:
        token = request.headers.get("x-ai-token", "").strip()

    if not token or not hmac.compare_digest(token, config.AI_SERVICE_TOKEN):
        raise HTTPException(
            status_code=401,
            detail="Invalid or missing AI service token.",
        )
