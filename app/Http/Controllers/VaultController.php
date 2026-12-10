<?php

namespace App\Http\Controllers;

use App\Models\Novel;
use Inertia\Inertia;
use Inertia\Response;

class VaultController extends Controller
{
    public const SUPPORTED_LOCALES = [
        'en' => 'English',
        'ro' => 'Română',
        'fr' => 'Français',
        'ko' => '한국어',
        'de' => 'Deutsch',
        'es' => 'Español',
        'it' => 'Italiano',
        'pt-BR' => 'Português (Brasil)',
        'tr' => 'Türkçe',
        'nb' => 'Norsk bokmål',
        'ru' => 'Русский',
        'uk' => 'Українська',
        'hu' => 'Magyar',
    ];

    public function index(string $locale = 'en'): Response
    {
        $locale = $this->resolveLocale($locale);

        $novels = Novel::withCount('chapters')
            ->with(['chapters.translations' => function ($query) use ($locale) {
                $query->whereIn('locale', [$locale, 'en']);
            }])
            ->orderBy('code')
            ->get()
            ->map(function (Novel $novel) use ($locale) {
                $firstChapter = $novel->chapters->first();
                $firstTranslation = $firstChapter?->translations->firstWhere('locale', $locale)
                    ?? $firstChapter?->translations->firstWhere('locale', 'en');

                return [
                    'id' => $novel->id,
                    'code' => $novel->code,
                    'slug' => $novel->slug,
                    'status' => $novel->status,
                    'clearance_level' => $novel->clearance_level,
                    'meta' => $novel->meta,
                    'chapters_count' => $novel->chapters_count,
                    'first_chapter_title' => $firstTranslation?->title,
                ];
            });

        return Inertia::render('VaultIndex', [
            'locale' => $locale,
            'supportedLocales' => self::SUPPORTED_LOCALES,
            'novels' => $novels,
        ]);
    }

    public function showDossier(string $locale, string $novelSlug): Response
    {
        $locale = $this->resolveLocale($locale);

        $novel = Novel::where('slug', $novelSlug)
            ->with(['chapters.translations' => function ($query) use ($locale) {
                $query->whereIn('locale', [$locale, 'en']);
            }])
            ->firstOrFail();

        $chapters = $novel->chapters->map(function ($chapter) use ($locale) {
            $translation = $chapter->translations->firstWhere('locale', $locale)
                ?? $chapter->translations->firstWhere('locale', 'en');

            return [
                'id' => $chapter->id,
                'chapter_number' => $chapter->chapter_number,
                'title' => $translation?->title ?? "Chapter {$chapter->chapter_number}",
                'slug' => $translation?->slug ?? "chapter-{$chapter->chapter_number}",
                'locale_available' => $chapter->translations->contains('locale', $locale),
                'is_auto_translated' => $translation?->is_auto_translated ?? false,
            ];
        });

        return Inertia::render('DossierShow', [
            'locale' => $locale,
            'supportedLocales' => self::SUPPORTED_LOCALES,
            'novel' => [
                'id' => $novel->id,
                'code' => $novel->code,
                'slug' => $novel->slug,
                'status' => $novel->status,
                'clearance_level' => $novel->clearance_level,
                'meta' => $novel->meta,
            ],
            'chapters' => $chapters,
        ]);
    }

    public function readChapter(string $locale, string $novelSlug, int $chapterNumber): Response
    {
        $locale = $this->resolveLocale($locale);

        $novel = Novel::where('slug', $novelSlug)
            ->with(['chapters' => fn ($q) => $q->orderBy('chapter_number')])
            ->firstOrFail();

        $chapter = $novel->chapters->firstWhere('chapter_number', $chapterNumber);
        abort_if(! $chapter, 404);

        $translations = $chapter->translations()->get();
        $currentTranslation = $translations->firstWhere('locale', $locale)
            ?? $translations->firstWhere('locale', 'en');

        abort_if(! $currentTranslation, 404);

        $availableLocales = $translations->pluck('locale')->values()->all();

        $prevChapter = $novel->chapters
            ->where('chapter_number', '<', $chapterNumber)
            ->last();

        $nextChapter = $novel->chapters
            ->where('chapter_number', '>', $chapterNumber)
            ->first();

        return Inertia::render('ChapterRead', [
            'locale' => $locale,
            'supportedLocales' => self::SUPPORTED_LOCALES,
            'availableLocales' => $availableLocales,
            'novel' => [
                'id' => $novel->id,
                'code' => $novel->code,
                'slug' => $novel->slug,
                'status' => $novel->status,
                'clearance_level' => $novel->clearance_level,
                'meta' => $novel->meta,
            ],
            'chapter' => [
                'id' => $chapter->id,
                'chapter_number' => $chapter->chapter_number,
                'title' => $currentTranslation->title,
                'content_html' => $currentTranslation->content_html,
                'is_auto_translated' => $currentTranslation->is_auto_translated,
                'resolved_locale' => $currentTranslation->locale,
            ],
            'navigation' => [
                'prev' => $prevChapter?->chapter_number,
                'next' => $nextChapter?->chapter_number,
            ],
        ]);
    }

    private function resolveLocale(string $locale): string
    {
        return array_key_exists($locale, self::SUPPORTED_LOCALES) ? $locale : 'en';
    }
}