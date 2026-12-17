"""
Configuration for the Agrifert AI service.

Every secret is read from the environment (or from python-ai/.env, which is
loaded here without any third-party dependency). Nothing secret is ever
written to source control or to the PHP frontend.

Key variables
-------------
AI_SERVICE_TOKEN   shared secret the PHP app must send as a Bearer token
AI_REQUIRE_AUTH    set to 0 only for local debugging
AI_PROVIDER        local | openai | openai_compatible | gemini
AI_API_KEY         provider key (only needed when AI_PROVIDER != local)
AI_MODEL           model name, e.g. gpt-4o-mini, llama-3.1-8b-instruct
AI_BASE_URL        for openai_compatible providers (Groq, Ollama, vLLM...)
"""

from __future__ import annotations

import os
from pathlib import Path

BASE_DIR = Path(__file__).resolve().parent.parent


def _load_env_file(path: Path) -> None:
    """Minimal .env reader: KEY=value, '#' comments, optional quotes.

    Real environment variables always win over the file.
    """
    if not path.is_file():
        return
    try:
        text = path.read_text(encoding="utf-8")
    except OSError:
        return
    for raw in text.splitlines():
        line = raw.strip()
        if not line or line.startswith("#") or "=" not in line:
            continue
        key, _, value = line.partition("=")
        key = key.strip()
        value = value.strip().strip('"').strip("'")
        if key and key not in os.environ:
            os.environ[key] = value


_load_env_file(BASE_DIR / ".env")


def _bool(name: str, default: bool) -> bool:
    raw = os.getenv(name)
    if raw is None:
        return default
    return raw.strip().lower() not in {"0", "false", "no", "off"}


def _int(name: str, default: int) -> int:
    raw = os.getenv(name)
    try:
        return int(raw) if raw else default
    except ValueError:
        return default


def _float(name: str, default: float) -> float:
    raw = os.getenv(name)
    try:
        return float(raw) if raw else default
    except ValueError:
        return default


# --- service security -----------------------------------------------------
AI_SERVICE_TOKEN: str = os.getenv("AI_SERVICE_TOKEN", "change-me-agrifert-ai-token")
AI_REQUIRE_AUTH: bool = _bool("AI_REQUIRE_AUTH", True)

# --- language model provider ---------------------------------------------
AI_PROVIDER: str = os.getenv("AI_PROVIDER", "local").strip().lower()
AI_API_KEY: str = os.getenv("AI_API_KEY", "").strip()
AI_MODEL: str = os.getenv("AI_MODEL", "gpt-4o-mini").strip()
AI_BASE_URL: str = os.getenv("AI_BASE_URL", "").strip().rstrip("/")
AI_TIMEOUT: float = _float("AI_TIMEOUT", 30.0)


# --- rate limiting (per client IP, per process) ---------------------------
RATE_LIMIT_CHAT_PER_MINUTE: int = _int("RATE_LIMIT_CHAT_PER_MINUTE", 60)


def using_llm() -> bool:
    """True when a real language model provider is configured."""
    return AI_PROVIDER != "local" and bool(AI_API_KEY)
