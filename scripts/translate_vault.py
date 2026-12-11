"""
RedStarVault Automated Translation Pipeline (OOP Architecture)
Scans /vault for English source chapters (en.md) and translates modified
or missing chapters into all 12 target locales.
"""

import argparse
import hashlib
import os
import sys
import time
from dataclasses import dataclass
from pathlib import Path
from typing import Optional

import yaml
from openai import OpenAI

from constants import (
    API_RATE_LIMIT_DELAY,
    CHAPTER_DIR_PATTERN,
    DEFAULT_BASE_URL,
    DEFAULT_MODEL,
    DEFAULT_TEMPERATURE,
    ENV_KEYS,
    GLOSSARY_FILENAME,
    HASH_LOCK_FILENAME,
    SOURCE_FILENAME,
    SYSTEM_PROMPT,
    TARGET_LOCALES,
)


@dataclass(frozen=True)
class PipelineConfig:
    """Immutable configuration resolved from environment variables and CLI arguments."""

    project_root: Path
    vault_dir: Path
    api_key: str
    base_url: str
    model: str
    novel_filter: Optional[str] = None
    force: bool = False

    @classmethod
    def from_environment(
        cls,
        project_root: Path,
        novel_filter: Optional[str] = None,
        force: bool = False,
    ) -> "PipelineConfig":
        cls._load_dotenv(project_root / ".env")

        api_key = os.environ.get("DEEPSEEK_API_KEY", "").strip()
        if not api_key:
            raise ValueError("DEEPSEEK_API_KEY is not set in environment or .env file.")

        vault_dir = project_root / "vault"
        if not vault_dir.is_dir():
            raise FileNotFoundError(f"Vault directory not found at {vault_dir}")

        return cls(
            project_root=project_root,
            vault_dir=vault_dir,
            api_key=api_key,
            base_url=os.environ.get("LLM_BASE_URL", DEFAULT_BASE_URL),
            model=os.environ.get("LLM_MODEL", DEFAULT_MODEL),
            novel_filter=novel_filter,
            force=force,
        )

    @staticmethod
    def _load_dotenv(env_path: Path) -> None:
        if not env_path.exists():
            return

        for raw_line in env_path.read_text(encoding="utf-8").splitlines():
            line = raw_line.strip()
            if not line or line.startswith("#") or "=" not in line:
                continue

            key, _, value = line.partition("=")
            key = key.strip()
            if key in ENV_KEYS and not os.environ.get(key):
                os.environ[key] = value.strip().strip('"').strip("'")


class ChapterTranslator:
    """Handles LLM prompt construction and translation via an OpenAI-compatible client."""

    def __init__(self, api_key: str, base_url: str, model: str, glossary_yaml: str) -> None:
        self.client = OpenAI(api_key=api_key, base_url=base_url)
        self.model = model
        self.glossary_yaml = glossary_yaml

    def translate(self, markdown: str, locale_code: str, language_name: str) -> Optional[str]:
        prompt = self._build_prompt(markdown, locale_code, language_name)

        try:
            response = self.client.chat.completions.create(
                model=self.model,
                messages=[
                    {"role": "system", "content": SYSTEM_PROMPT},
                    {"role": "user", "content": prompt},
                ],
                temperature=DEFAULT_TEMPERATURE,
            )
            raw_text = response.choices[0].message.content
            if not raw_text:
                return None

            return self._strip_code_fences(raw_text)
        except Exception as exc:
            print(f"   [ERROR] API call failed for [{locale_code}]: {exc}", file=sys.stderr)
            return None

    def _build_prompt(self, markdown: str, locale_code: str, language_name: str) -> str:
        return (
            f"Translate the following speculative-fiction dramatic script chapter from English "
            f"into {language_name} (locale: {locale_code}).\n\n"
            "Strict Rules:\n"
            "1. Preserve ALL Markdown formatting strictly (headings like `# Title`, `## Subheading`, "
            "bold, italics, blockquotes, lists, horizontal rules).\n"
            f"2. Translate the `# Title` heading naturally and evocatively into {language_name}.\n"
            "3. Genre & Format: This is a pure science-fiction dramatic script written in stage-play format "
            "(`**CHARACTER_NAME:** Dialogue` and `[stage directions]`). Preserve all `**CHARACTER_NAME:**` "
            "labels and bracketed stage directions strictly; keep character names in their original form, "
            "and translate dialogue naturally with sharp theatrical rhythm and subtext.\n"
            "4. Adhere strictly to the Universe Glossary below whenever those terms appear.\n"
            "5. Output ONLY the translated Markdown content. Do not include any preamble, explanations, "
            "or wrapping ```markdown fences.\n\n"
            f"Universe Glossary:\n{self.glossary_yaml}\n\n"
            f"Source Markdown (English):\n{markdown}\n"
        )

    @staticmethod
    def _strip_code_fences(text: str) -> str:
        cleaned = text.strip()
        if cleaned.startswith("```"):
            lines = cleaned.splitlines()
            if len(lines) >= 2 and lines[-1].strip() == "```":
                cleaned = "\n".join(lines[1:-1]).strip()
        return cleaned


class VaultTranslationPipeline:
    """Orchestrates scanning dossiers, hash-checking changes, and writing translated files."""

    def __init__(self, config: PipelineConfig) -> None:
        self.config = config
        glossary_yaml = self._load_glossary()
        self.translator = ChapterTranslator(
            api_key=config.api_key,
            base_url=config.base_url,
            model=config.model,
            glossary_yaml=glossary_yaml,
        )

    def run(self) -> int:
        novel_dirs = self._discover_novels()
        if not novel_dirs:
            print("No matching dossier directories found in /vault.")
            return 0

        for novel_dir in novel_dirs:
            self._process_novel(novel_dir)

        print("Translation pipeline completed.")
        return 0

    def _load_glossary(self) -> str:
        glossary_file = self.config.vault_dir / GLOSSARY_FILENAME
        if not glossary_file.exists():
            return ""

        parsed = yaml.safe_load(glossary_file.read_text(encoding="utf-8"))
        return yaml.safe_dump(parsed, allow_unicode=True, sort_keys=False)

    def _discover_novels(self) -> list[Path]:
        dirs = sorted(
            d for d in self.config.vault_dir.iterdir()
            if d.is_dir() and not d.name.startswith("_")
        )
        if self.config.novel_filter:
            dirs = [d for d in dirs if d.name == self.config.novel_filter]
        return dirs

    def _process_novel(self, novel_dir: Path) -> None:
        print(f"Processing dossier: {novel_dir.name}")
        chapter_dirs = sorted(
            d for d in novel_dir.iterdir()
            if d.is_dir() and CHAPTER_DIR_PATTERN.match(d.name)
        )

        for chapter_dir in chapter_dirs:
            self._process_chapter(chapter_dir)

    def _process_chapter(self, chapter_dir: Path) -> None:
        source_file = chapter_dir / SOURCE_FILENAME
        if not source_file.exists():
            return

        source_text = source_file.read_text(encoding="utf-8")
        current_hash = self._compute_sha256(source_text)
        hash_file = chapter_dir / HASH_LOCK_FILENAME
        previous_hash = hash_file.read_text(encoding="utf-8").strip() if hash_file.exists() else None

        source_changed = current_hash != previous_hash
        all_succeeded = True

        for locale_code, language_name in TARGET_LOCALES.items():
            target_file = chapter_dir / f"{locale_code}.md"

            if not source_changed and not self.config.force and target_file.exists():
                continue

            print(f"   ↳ {chapter_dir.name} -> [{locale_code}] ({language_name})...")
            translated = self.translator.translate(source_text, locale_code, language_name)

            if translated:
                target_file.write_text(translated + "\n", encoding="utf-8")
            else:
                all_succeeded = False

            time.sleep(API_RATE_LIMIT_DELAY)

        if all_succeeded:
            hash_file.write_text(current_hash + "\n", encoding="utf-8")

    @staticmethod
    def _compute_sha256(content: str) -> str:
        return hashlib.sha256(content.encode("utf-8")).hexdigest()


def parse_args() -> argparse.Namespace:
    parser = argparse.ArgumentParser(
        description="Translate RedStarVault English chapters into 12 target languages."
    )
    parser.add_argument(
        "--novel",
        type=str,
        default=None,
        help="Filter by dossier folder name (e.g. 01-juche-archipelago)",
    )
    parser.add_argument(
        "--force",
        action="store_true",
        help="Re-translate all chapters even if source hash matches",
    )
    return parser.parse_args()


def main() -> int:
    args = parse_args()
    project_root = Path(__file__).resolve().parent.parent

    try:
        config = PipelineConfig.from_environment(
            project_root=project_root,
            novel_filter=args.novel,
            force=args.force,
        )
    except (ValueError, FileNotFoundError) as exc:
        print(f"Configuration error: {exc}", file=sys.stderr)
        return 1

    pipeline = VaultTranslationPipeline(config)
    return pipeline.run()


if __name__ == "__main__":
    raise SystemExit(main())