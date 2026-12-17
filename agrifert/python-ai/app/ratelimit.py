"""Small in-memory sliding-window rate limiter (per client IP, per process).

The PHP layer already rate-limits per user session; this is the second
defence if someone calls the FastAPI service directly. State lives in the
process, which is fine for a single-worker local deployment.
"""

from __future__ import annotations

import threading
import time
from collections import defaultdict, deque

_lock = threading.Lock()
_hits: dict[str, deque] = defaultdict(deque)


def allow(key: str, limit: int, window_seconds: int = 60) -> bool:
    """Return True (and record the hit) when the caller is under the limit."""
    now = time.time()
    with _lock:
        bucket = _hits[key]
        while bucket and bucket[0] <= now - window_seconds:
            bucket.popleft()
        if len(bucket) >= limit:
            return False
        bucket.append(now)
        return True


def retry_after(key: str, window_seconds: int = 60) -> int:
    """Seconds until the oldest hit falls out of the window."""
    with _lock:
        bucket = _hits[key]
        if not bucket:
            return 1
        return max(1, int(bucket[0] + window_seconds - time.time()) or 1)
