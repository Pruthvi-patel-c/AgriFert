"""
Agrifert chatbot logic.

- Local knowledge base (when AI_PROVIDER == "local", no API key).  The local
  engine composes a different answer for each crop + intent pair.
- Optional OpenAI / OpenAI-compatible / Google Gemini providers when a key is
  supplied in the environment.  Credentials never touch the PHP frontend.
"""
from __future__ import annotations

import json
import logging
import time
import urllib.request
import urllib.error
from typing import Any, Dict, List, Optional

from app import config, schemas
from app.knowledge import (
    DISCLAIMER,
    GREETING,
    compose,
    recommend_products,
)

log = logging.getLogger("ai.chatbot")

_SYSTEM_PROMPT = (
    "You are AgriFert, an agriculture assistant for Indian farmers. "
    "Answer in the language the user writes (en / hi / kn). "
    "Prioritise agriculture: crops, fertiliser, irrigation, soil, pests, diseases. "
    "Be practical and humble: never present uncertain advice as guaranteed fact. "
    "For fertiliser doses, always tell the user to check the product label and a soil test. "
    "If the user asks about a product available on AgriFert, and the product list "
    "below contains a relevant item, recommend that real product by name and price. "
    "If unsure, say so and point to a local agricultural officer or a soil test. "
    "Keep the reply short and useful. "
)

if config.AI_PROVIDER in {"openai", "openai_compatible", "gemini"} and config.using_llm():
    SYSTEM_PROMPT = (
        _SYSTEM_PROMPT +
        "\n\nProduct list for recommendations (if relevant):\n" +
        "PLACEHOLDER_PRODUCTS"
    )


def _product_context(products: List[dict]) -> str:
    lines = ["id | slug | name | category | price | url"]
    for p in products[:30]:
        lines.append(
            f'{p.get("id","")} | {p.get("slug","")} | '
            f'{p.get("name_en_txt","") or p.get("name","")} | '
            f'{p.get("category","")} | '
            f'{p.get("price",0)} | '
            f'/product.php?slug={p.get("slug","")}'
        )
    return "\n".join(lines[:40])


def llm_reply(
    message: str,
    history: List[schemas.ChatMessage],
    lang: str,
    products: List[dict],
) -> schemas.ChatReply:
    """Ask the configured language model provider, with a robust fallback."""
    start = time.time()
    context = _product_context(products)
    system = _SYSTEM_PROMPT.replace("PLACEHOLDER_PRODUCTS", context)

    messages: list[dict] = [{"role": "system", "content": system}]
    for h in history[-8:]:
        messages.append({"role": h.role, "content": h.content})
    messages.append({"role": "user", "content": message})

    payload: dict = {
        "model": config.AI_MODEL,
        "messages": messages,
        "temperature": 0.7,
        "max_tokens": 1024,
        "stream": False,
    }
    if config.AI_PROVIDER == "gemini":
        payload = {
            "contents": [{"role": "user", "parts": [{"text": _build_gemini_text(messages, message)}]}],
            "generationConfig": {"temperature": 0.7, "maxOutputTokens": 1024},
        }

    headers = {"Content-Type": "application/json"}
    if config.AI_PROVIDER == "gemini":
        # Gemini takes the API key in this header, not as a Bearer token.
        headers["x-goog-api-key"] = config.AI_API_KEY
    else:
        headers["Authorization"] = f"Bearer {config.AI_API_KEY}"
    url = _build_url()

    body = json.dumps(payload).encode("utf8")
    last_error = ""
    for attempt in range(3):
        try:
            req = urllib.request.Request(url, body, headers)
            with urllib.request.urlopen(req, timeout=config.AI_TIMEOUT) as resp:
                data = _parse_json(resp.read())
            return _reply_from_provider(data, message, lang, products, "llm", config.AI_MODEL, time.time() - start)
        except urllib.error.HTTPError as exc:
            try:
                detail = exc.read().decode("utf-8", "replace")[:300]
            except Exception:  # noqa: BLE001
                detail = ""
            last_error = f"HTTP {exc.code} {exc.reason} {detail}"
            # Retry only when the provider is busy or has a short outage.
            if exc.code in (429, 500, 502, 503, 504) and attempt < 2:
                time.sleep(1.5 * (attempt + 1))
                continue
            break
        except (urllib.error.URLError, OSError, KeyError, ValueError, TimeoutError) as exc:
            last_error = str(exc)
            if attempt < 2:
                time.sleep(1.5 * (attempt + 1))
                continue
            break
    log.warning("LLM request failed: %s", last_error)
    return fallback_reply(message, lang, products, "llm", history)


def _build_gemini_text(messages: list, message: str) -> str:
    txt = ""
    for m in messages[:-1]:
        txt += f"\n[{m.get('role','')}] {m.get('content','')}"
    txt += f"\n[ user ] {message}"
    return txt


_OPENAI_BASE = "https://api.openai.com/v1"
_GEMINI_BASE = "https://generativelanguage.googleapis.com/v1beta"


def _build_url() -> str:
    base = (config.AI_BASE_URL or "").strip().rstrip("/")
    if config.AI_PROVIDER == "gemini":
        # The example .env once shipped the OpenAI URL; ignore that for Gemini.
        if not base or "api.openai.com" in base:
            base = _GEMINI_BASE
        return f"{base}/models/{config.AI_MODEL}:generateContent"
    if config.AI_PROVIDER in ("openai", "openai_compatible"):
        if not base:
            base = _OPENAI_BASE
        return f"{base}/chat/completions"
    return ""


def _parse_json(data: bytes) -> dict:
    import json as _json
    return _json.loads(data)


def _reply_from_provider(
    data: dict, message: str, lang: str, products: list,
    mode: str, model: str, elapsed: float,
) -> schemas.ChatReply:
    text = ""
    try:
        if config.AI_PROVIDER == "gemini":
            candidates = data.get("candidates", [])
            if candidates:
                text = candidates[0].get("content", {}).get("parts", [{}])[0].get("text", "")
        else:
            choices = data.get("choices", [{}])
            if choices:
                text = choices[0].get("message", {}).get("content", "")
    except Exception as exc:  # noqa: BLE001
        log.warning("provider parse error: %s", exc)

    if not text or len(text) < 5:
        return fallback_reply(message, lang, products, mode)

    recs = recommend_products(text, products, lang)
    return schemas.ChatReply(
        reply=text.strip(),
        provider=config.AI_PROVIDER or "local",
        mode=mode,
        model=model,
        language=lang,
        suggestions=[],
        products=_normalize_products(recs, products),
        disclaimer=DISCLAIMER.get(lang, DISCLAIMER["en"]),
        latency_ms=max(1, int(elapsed * 1000)),
    )


def _normalize_products(raw: list, products: list) -> list:
    """Shape any candidate product into ``schemas.RecommendedProduct`` fields.

    The knowledge base and the LLM both produce loose dictionaries; Pydantic
    rejects missing required fields, so everything is funnelled through here.
    """
    by_slug = {str(p.get("slug") or ""): p for p in (products or []) if isinstance(p, dict)}
    out = []
    for item in raw or []:
        if not isinstance(item, dict):
            continue
        slug = str(item.get("slug") or "").strip()
        catalogue = by_slug.get(slug, {})
        name = str(
            item.get("name")
            or item.get("name_en_txt")
            or catalogue.get("name_en_txt")
            or catalogue.get("name")
            or slug
        ).strip()
        if not slug and not name:
            continue
        out.append({
            "slug": slug,
            "name": name,
            "category": str(item.get("category") or catalogue.get("category") or ""),
            "price": int(item.get("price") or catalogue.get("price") or 0),
            "unit": str(item.get("unit") or catalogue.get("unit") or ""),
            "url": str(item.get("url") or (f"/product.php?slug={slug}" if slug else "")),
            "reason": str(item.get("reason") or ""),
        })
    return out[:3]


def fallback_reply(
    message: str,
    lang: str,
    products: list,
    mode: str,
    history: Optional[List[schemas.ChatMessage]] = None,
) -> schemas.ChatReply:
    """Answer with the local knowledge engine (crop + intent composer)."""
    start = time.time()
    out = compose(message, lang, history)
    recs = recommend_products(message, products, lang, prefer=out.get("categories"))
    return schemas.ChatReply(
        reply=out["text"],
        provider="local",
        mode=mode,
        model="knowledge-base",
        language=lang,
        suggestions=list(out.get("suggestions") or [])[:2],
        products=_normalize_products(recs, products),
        disclaimer=DISCLAIMER.get(lang, DISCLAIMER["en"]),
        latency_ms=max(1, int((time.time() - start) * 1000)),
    )


def generate_reply(
    message: str,
    history: List[schemas.ChatMessage],
    lang: str,
    context: List[dict],
) -> schemas.ChatReply:
    """Public entrypoint used by the FastAPI chat route."""
    if config.using_llm():
        try:
            return llm_reply(message, history, lang, context)
        except Exception as exc:  # noqa: BLE001 - best effort fallback
            log.exception("LLM path failed entirely: %s", exc)
            return fallback_reply(message, lang, context, "llm", history)
    return fallback_reply(message, lang, context, "local", history)


if __name__ == "__main__":
    print(generate_reply("hello", [], "en", []))
