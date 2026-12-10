<?php

namespace App\Console\Commands;

use App\Models\Chapter;
use App\Models\ChapterTranslation;
use App\Models\Novel;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use League\CommonMark\GithubFlavoredMarkdownConverter;
use Symfony\Component\Yaml\Yaml;

class SyncVaultContent extends Command
{
    protected $signature = 'vault:sync {--force : Force re-sync even if source hashes match}';
    protected $description = 'Synchronize novels and multilingual markdown chapters from /vault into PostgreSQL';

    public function handle(): int
    {
        $vaultPath = base_path('vault');

        if (! File::isDirectory($vaultPath)) {
            $this->error("Vault directory not found at: {$vaultPath}");
            return self::FAILURE;
        }

        $converter = new GithubFlavoredMarkdownConverter([
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);

        $novelDirectories = collect(File::directories($vaultPath))
            ->reject(fn (string $dir) => str_starts_with(basename($dir), '_'))
            ->sort();

        if ($novelDirectories->isEmpty()) {
            $this->warn('No dossier directories found in /vault.');
            return self::SUCCESS;
        }

        foreach ($novelDirectories as $novelDir) {
            $yamlFile = "{$novelDir}/novel.yaml";

            if (! File::exists($yamlFile)) {
                $this->warn("Skipping {$novelDir}: missing novel.yaml");
                continue;
            }

            $config = Yaml::parseFile($yamlFile);
            $dirName = basename($novelDir);
            $slug = preg_replace('/^\d+-/', '', $dirName);

            $novel = Novel::updateOrCreate(
                ['code' => $config['id']],
                [
                    'slug' => $slug,
                    'status' => $config['status'] ?? 'DRAFT',
                    'clearance_level' => $config['clearance_level'] ?? 1,
                    'meta' => [
                        'code_name' => $config['code_name'] ?? Str::upper(Str::snake($slug)),
                        'timeline_year' => $config['timeline_year'] ?? null,
                        'coordinates' => $config['coordinates'] ?? null,
                        'ambient_audio' => $config['ambient_audio'] ?? null,
                        'genre_tags' => $config['genre_tags'] ?? [],
                    ],
                ]
            );

            $this->info("Synced Dossier [{$novel->code}] -> {$novel->slug}");

            $chapterDirectories = collect(File::directories($novelDir))
                ->filter(fn (string $dir) => preg_match('/^ch-\d+$/', basename($dir)))
                ->sort();

            foreach ($chapterDirectories as $chapterDir) {
                $chapterNumber = (int) Str::after(basename($chapterDir), 'ch-');
                $enFile = "{$chapterDir}/en.md";
                $sourceHash = File::exists($enFile) ? hash_file('sha256', $enFile) : null;

                $chapter = Chapter::firstOrCreate(
                    [
                        'novel_id' => $novel->id,
                        'chapter_number' => $chapterNumber,
                    ],
                    ['source_hash' => $sourceHash]
                );

                $hashChanged = $chapter->source_hash !== $sourceHash;

                if ($hashChanged) {
                    $chapter->update(['source_hash' => $sourceHash]);
                }

                $markdownFiles = File::glob("{$chapterDir}/*.md");

                foreach ($markdownFiles as $mdFile) {
                    $locale = pathinfo($mdFile, PATHINFO_FILENAME);

                    if (! $hashChanged && ! $this->option('force') && $chapter->translations()->where('locale', $locale)->exists()) {
                        continue;
                    }

                    $rawMarkdown = File::get($mdFile);
                    [$title, $bodyMarkdown] = $this->extractTitleAndBody($rawMarkdown, $chapterNumber);
                    $html = (string) $converter->convert($bodyMarkdown);

                    ChapterTranslation::updateOrCreate(
                        [
                            'chapter_id' => $chapter->id,
                            'locale' => $locale,
                        ],
                        [
                            'title' => $title,
                            'slug' => Str::slug($title) ?: "chapter-{$chapterNumber}",
                            'content_html' => $html,
                            'is_auto_translated' => $locale !== 'en',
                        ]
                    );

                    $this->line("   ↳ Chapter {$chapterNumber} [{$locale}]: {$title}");
                }
            }
        }

        $this->info('Vault synchronization complete.');
        return self::SUCCESS;
    }

    private function extractTitleAndBody(string $markdown, int $chapterNumber): array
    {
        $lines = preg_split("/\r\n|\n|\r/", ltrim($markdown));
        $firstLine = $lines[0] ?? '';

        if (str_starts_with($firstLine, '# ')) {
            $title = trim(substr($firstLine, 2));
            $body = implode("\n", array_slice($lines, 1));
            return [$title, ltrim($body)];
        }

        return ["Chapter {$chapterNumber}", $markdown];
    }
}