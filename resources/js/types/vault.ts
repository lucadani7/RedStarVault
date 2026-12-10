export type SupportedLocale =
    | 'en' | 'ro' | 'fr' | 'ko' | 'de' | 'es'
    | 'it' | 'pt-BR' | 'tr' | 'nb' | 'ru' | 'uk' | 'hu';

export interface NovelMeta {
    code_name?: string;
    timeline_year?: number | null;
    coordinates?: {
        lat: number;
        lng: number;
    } | null;
    ambient_audio?: string | null;
    genre_tags?: string[];
}

export interface NovelSummary {
    id: number;
    code: string;
    slug: string;
    status: 'DRAFT' | 'IN_PROGRESS' | 'COMPLETED';
    clearance_level: number;
    meta: NovelMeta;
    chapters_count?: number;
    first_chapter_title?: string | null;
}

export interface ChapterListItem {
    id: number;
    chapter_number: number;
    title: string;
    slug: string;
    locale_available: boolean;
    is_auto_translated: boolean;
}

export interface ChapterContent {
    id: number;
    chapter_number: number;
    title: string;
    content_html: string;
    is_auto_translated: boolean;
    resolved_locale: SupportedLocale;
}