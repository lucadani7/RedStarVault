"""
Configuration constants and locale mappings for the RedStarVault translation pipeline.
"""

import re
from typing import Final

TARGET_LOCALES: Final[dict[str, str]] = {
    "ro": "Romanian",
    "fr": "French",
    "ko": "Korean",
    "de": "German",
    "es": "Spanish",
    "it": "Italian",
    "pt-BR": "Brazilian Portuguese",
    "tr": "Turkish",
    "nb": "Norwegian Bokmål",
    "ru": "Russian",
    "uk": "Ukrainian",
    "hu": "Hungarian",
}

DEFAULT_BASE_URL: Final[str] = "https://openrouter.ai/api/v1"
DEFAULT_MODEL: Final[str] = "deepseek/deepseek-chat-v3-0324:free"
DEFAULT_TEMPERATURE: Final[float] = 0.3
API_RATE_LIMIT_DELAY: Final[float] = 0.3

SOURCE_FILENAME: Final[str] = "en.md"
HASH_LOCK_FILENAME: Final[str] = ".en.sha256"
GLOSSARY_FILENAME: Final[str] = "_glossary.yaml"

CHAPTER_DIR_PATTERN: Final[re.Pattern[str]] = re.compile(r"^ch-\d+$")

ENV_KEYS: Final[set[str]] = {"DEEPSEEK_API_KEY", "LLM_BASE_URL", "LLM_MODEL"}

SYSTEM_PROMPT: Final[str] = (
    "You are a literary speculative-fiction dramatic translator for the RedStarVault archive."
)