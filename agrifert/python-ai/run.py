#!/usr/bin/env python3
"""Agrifert AI service runner.

Start the FastAPI service (Python) that the PHP frontend calls.

Usage:
    python run.py start   -- start uvicorn in the background
    python run.py stop    -- stop the background service
    python run.py restart -- restart
    python run.py status  -- print status and the health endpoint
    python run.py logs    -- print the last 40 log lines

Configuration
-------------
- Change python-ai/.env before first run.
  - AI_SERVICE_TOKEN must match agrifert-php/config/config.php.
  - AI_PROVIDER=local runs the Agrifert knowledge base without an API key.
  - AI_PROVIDER=openai / gemini / openai_compatible requires AI_API_KEY.
- MariaDB must be running for the PHP app; the Python service calls MySQL only
  when it is told to persist history/reports from the PHP layer.  The service
  itself does not open a database connection directly.

FastAPI will listen on 127.0.0.1:8000 and expose:
    GET  /health
    POST /v1/chat

Local development (no auth) — only for debugging:
    AI_REQUIRE_AUTH=0
"""

from __future__ import annotations

import os
import signal
import subprocess
import sys
import time
from pathlib import Path

HERE = Path(__file__).resolve().parent
APP_DIR = HERE.parent / "agrifert-php"
AI_DIR = HERE
LOG = HERE / "runtime" / "ai.log"

PYTHON = AI_DIR / ".venv-ai" / "bin" / "python"
UVICORN = "app.main:app"
HOST = "127.0.0.1"
PORT = 8000
PID_FILE = HERE / "runtime" / "ai.pid"


def _env() -> dict:
    env = os.environ.copy()
    env.setdefault("PYTHONPATH", str(AI_DIR))
    return env


def _resolve_python() -> Path:
    venv = AI_DIR / ".venv-ai"
    if venv.is_dir():
        # Windows virtualenvs keep python in Scripts/, Linux keeps it in bin/.
        for rel in (Path("Scripts") / "python.exe", Path("Scripts") / "python", Path("bin") / "python"):
            python = venv / rel
            if python.is_file():
                return python
    return Path(sys.executable)


PYTHON_BIN = _resolve_python()


def _pid_alive(pid: int) -> bool:
    """True if the process exists.  Safe on Windows: os.kill() would end it."""
    if os.name == "nt":
        import ctypes
        PROCESS_QUERY_LIMITED_INFORMATION = 0x1000
        STILL_ACTIVE = 259
        try:
            kernel32 = ctypes.windll.kernel32
            kernel32.OpenProcess.restype = ctypes.c_void_p
            handle = kernel32.OpenProcess(PROCESS_QUERY_LIMITED_INFORMATION, False, int(pid))
        except (AttributeError, OSError, ValueError):
            return False
        if not handle:
            return False
        try:
            code = ctypes.c_ulong()
            if not kernel32.GetExitCodeProcess(ctypes.c_void_p(handle), ctypes.byref(code)):
                return False
            return code.value == STILL_ACTIVE
        except OSError:
            return False
        finally:
            kernel32.CloseHandle(ctypes.c_void_p(handle))
    try:
        os.kill(pid, 0)
    except PermissionError:
        return True
    except OSError:
        return False
    # A finished process can stay as a zombie for a moment; it is not running.
    try:
        with open(f"/proc/{pid}/stat", "r", encoding="utf-8", errors="replace") as fh:
            fields = fh.read().split()
        if len(fields) > 2 and fields[2] == "Z":
            return False
    except OSError:
        pass
    return True


def _terminate(pid: int) -> None:
    """Stop the service process on Windows and on POSIX."""
    if os.name == "nt":
        subprocess.run(["taskkill", "/PID", str(pid), "/T", "/F"],
                       stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
        return
    try:
        os.kill(pid, signal.SIGTERM)
    except OSError:
        pass  # already gone, or not our process


def start(detach: bool = True) -> int:
    os.makedirs(HERE / "runtime", exist_ok=True)
    if PID_FILE.exists():
        try:
            old = int(PID_FILE.read_text().strip())
        except (OSError, ValueError):
            old = 0
        if old and _pid_alive(old):
            print(f"Service already running (pid {old}). Stopping first.")
            stop()
        else:
            PID_FILE.unlink(missing_ok=True)

    cmd = [
        str(PYTHON_BIN), "-m", "uvicorn", UVICORN,
        "--host", HOST, "--port", str(PORT),
        "--log-level", "info",
        "--no-access-log",
    ]
    # uvicorn has no --log-file option, so send the output to the log file here.
    if detach:
        LOG.parent.mkdir(parents=True, exist_ok=True)
        if _port_open():
            print("Port 8000 is already in use. Run 'python run.py stop', or end the other program, then try again.")
            return -1
        with open(LOG, "ab") as log_file:
            proc = subprocess.Popen(cmd, cwd=str(AI_DIR), env=_env(),
                                    stdout=log_file, stderr=subprocess.STDOUT)
        PID_FILE.write_text(str(proc.pid))
    else:
        proc = subprocess.Popen(cmd, cwd=str(AI_DIR), env=_env())

    if detach:
        # Wait for the port to come up.
        for _ in range(40):
            if proc.poll() is not None:
                break  # the service stopped at once: read the log below
            if _port_open():
                print(f"AI service started on http://{HOST}:{PORT} (pid {proc.pid})")
                print(f"Health: http://{HOST}:{PORT}/health   Log: {LOG}")
                return proc.pid
            time.sleep(0.5)
        PID_FILE.unlink(missing_ok=True)
        if proc.poll() is None:
            _terminate(proc.pid)
        print("Service did not start. Last lines of runtime/ai.log:")
        logs(15)
        print('Most common cause: the packages are missing. Run: python -m pip install -r requirements.txt')
        return -1
    return proc.pid


def stop() -> bool:
    if not PID_FILE.exists():
        print("No PID file found.")
        return True
    try:
        pid = int(PID_FILE.read_text().strip())
    except ValueError:
        PID_FILE.unlink(missing_ok=True)
        print("Invalid PID file.")
        return False

    if not _pid_alive(pid):
        PID_FILE.unlink(missing_ok=True)
        print(f"Process {pid} already gone.")
        return True

    _terminate(pid)
    for _ in range(20):
        if not _pid_alive(pid):
            PID_FILE.unlink(missing_ok=True)
            print(f"Service stopped (pid {pid}).")
            return True
        time.sleep(0.2)
    print(f"Process {pid} did not stop cleanly; try again or kill manually.")
    return False


def restart() -> int:
    stop()
    time.sleep(1)
    return start()


def status() -> bool:
    pid = None
    if PID_FILE.exists():
        try:
            candidate = int(PID_FILE.read_text().strip())
        except (OSError, ValueError):
            candidate = 0
        if candidate and _pid_alive(candidate):
            pid = candidate

    if pid is None:
        print("AI service: not running.")
        print(f"Start it:  python run.py start")
        print(f"Or manually:  {PYTHON_BIN} -m uvicorn app.main:app --host {HOST} --port {PORT}  (run this inside the python-ai folder)")
        return False

    print(f"AI service: running (pid {pid})")
    print(f"Health:   http://{HOST}:{PORT}/health")
    print(f"Log:    {LOG}")

    if _port_open():
        print("Port 8000: open")
    else:
        print("Port 8000: closed")

    # Check the health endpoint via the shell.
    try:
        import urllib.request
        req = urllib.request.Request(f"http://{HOST}:{PORT}/health")
        with urllib.request.urlopen(req, timeout=3) as resp:
            body = resp.read()
            print(f"Health response: {body[:200]!r}")
    except Exception as e:
        print(f"Health check failed: {e}")

    return True


def logs(n: int = 40) -> None:
    if not LOG.exists():
        print("No log file yet.")
        return
    lines = LOG.read_text(encoding="utf-8", errors="replace").splitlines()
    for line in lines[-n:]:
        print(line)


def _port_open() -> bool:
    import socket
    s = socket.socket()
    s.settimeout(0.25)
    try:
        s.connect((HOST, PORT))
        return True
    except OSError:
        return False
    finally:
        s.close()


if __name__ == "__main__":
    action = sys.argv[1] if len(sys.argv) > 1 else "status"
    if action == "start":
        pid = start()
        sys.exit(0 if pid > 0 else 1)
    elif action == "stop":
        ok = stop()
        sys.exit(0 if ok else 1)
    elif action == "restart":
        sys.exit(0 if restart() > 0 else 1)
    elif action == "status":
        sys.exit(0 if status() else 1)
    elif action == "logs":
        logs()
        sys.exit(0)
    else:
        print(f"Unknown action: {action}")
        print("Usage: python run.py [start|stop|restart|status|logs]")
        sys.exit(2)
