<?php

declare(strict_types=1);

namespace Koertho\SermonsBundle\Import;

use Contao\CoreBundle\Filesystem\VirtualFilesystem;
use Contao\StringUtil;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\ParameterBag\ContainerBagInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

final class WordpressWxrImporter
{
    /**
     * @var array<string, string>
     */
    private array $mediaCache = [];

    public function __construct(
        private readonly Connection $connection,
        private readonly ContainerBagInterface $parameterBag,
        private readonly VirtualFilesystem $filesStorage,
    ) {
    }

    /**
     * @return array<string, int>
     */
    public function import(string $filePath, ImportOptions $options, SymfonyStyle $io): array
    {
        if (!is_file($filePath)) {
            throw new \RuntimeException(sprintf('Die Datei "%s" wurde nicht gefunden.', $filePath));
        }

        $xml = $this->loadXml($filePath);

        $summary = [
            'sermons' => 0,
            'speakers' => 0,
            'series' => 0,
            'types' => 0,
            'warnings' => 0,
        ];

        if ($options->reset) {
            $this->resetData($options, $io);
        }

        $channel = $xml->channel;
        $namespaces = $xml->getNamespaces(true);
        $wpNamespace = $namespaces['wp'] ?? null;
        $contentNamespace = $namespaces['content'] ?? null;
        $excerptNamespace = $namespaces['excerpt'] ?? null;

        if (null === $wpNamespace) {
            throw new \RuntimeException('Die WXR-Datei enthält keinen wp-Namespace.');
        }

        $attachmentUrls = $this->extractAttachmentUrls($channel, $wpNamespace);
        $termMaps = $this->importTerms($channel, $wpNamespace, $attachmentUrls, $options, $io, $summary);
        $importMedia = $options->importMedia && !$options->dryRun;

        foreach ($channel->item as $item) {
            $wp = $item->children($wpNamespace);

            if ('wpfc_sermon' !== (string) $wp->post_type) {
                continue;
            }

            $postMeta = $this->extractPostMeta($item, $wpNamespace);
            $taxonomyMap = $this->extractTaxonomyMap($item);

            $speakerIds = [];

            foreach ($taxonomyMap['wpfc_preacher'] ?? [] as $slug => $name) {
                $id = $termMaps['wpfc_preacher'][$slug] ?? null;

                if (null === $id) {
                    $id = $this->insertSpeaker($name, $slug, 0, $options);
                    $termMaps['wpfc_preacher'][$slug] = $id;

                    if (!$options->dryRun) {
                        ++$summary['speakers'];
                    }
                }

                $speakerIds[] = $id;
            }

            $seriesId = $this->resolveSingleTaxonomyId(
                'wpfc_sermon_series',
                $taxonomyMap['wpfc_sermon_series'] ?? [],
                $termMaps,
                $options,
                $summary,
                fn (string $name, string $slug) => $this->insertSeries($name, $slug, '', null, $options),
                $io,
            );

            $typeId = $this->resolveSingleTaxonomyId(
                'wpfc_service_type',
                $taxonomyMap['wpfc_service_type'] ?? [],
                $termMaps,
                $options,
                $summary,
                fn (string $name, string $slug) => $this->insertType($name, $slug, '', $options),
                $io,
            );

            $description = trim((string) ($contentNamespace ? $item->children($contentNamespace)->encoded : ''));

            if ('' === $description && $excerptNamespace) {
                $description = trim((string) $item->children($excerptNamespace)->encoded);
            }

            $videoUrl = trim((string) ($postMeta['sermon_video_link'][0] ?? ''));
            $mediaUuids = [];
            $attachmentUuids = [];
            $imageUuid = null;

            if ($importMedia) {
                $audioUrl = trim((string) ($postMeta['sermon_audio'][0] ?? ''));

                if ('' !== $audioUrl) {
                    $audioUuid = $this->importMediaFile($audioUrl, $options->audioDir, 'audio', $io, $summary);

                    if (null !== $audioUuid) {
                        $mediaUuids[] = $audioUuid;
                    }
                }

                $rawVideoValue = trim((string) ($postMeta['sermon_video'][0] ?? ''));

                if ('' !== $rawVideoValue) {
                    if ($this->looksLikeDownloadableFile($rawVideoValue)) {
                        $videoUuid = $this->importMediaFile($rawVideoValue, $options->videoDir, 'video', $io, $summary);

                        if (null !== $videoUuid) {
                            $mediaUuids[] = $videoUuid;
                        }
                    } elseif ('' === $videoUrl && filter_var($rawVideoValue, \FILTER_VALIDATE_URL)) {
                        $videoUrl = $rawVideoValue;
                    } else {
                        $io->warning(sprintf('Eingebettetes Video für Predigt "%s" wurde übersprungen.', (string) $item->title));
                        ++$summary['warnings'];
                    }
                }

                foreach (['sermon_notes', 'sermon_bulletin'] as $attachmentKey) {
                    foreach ($postMeta[$attachmentKey] ?? [] as $attachmentUrl) {
                        $attachmentUuid = $this->importMediaFile((string) $attachmentUrl, $options->attachmentDir, 'attachment', $io, $summary);

                        if (null !== $attachmentUuid) {
                            $attachmentUuids[] = $attachmentUuid;
                        }
                    }
                }

                $thumbnailId = trim((string) ($postMeta['_thumbnail_id'][0] ?? ''));

                if ('' !== $thumbnailId && isset($attachmentUrls[$thumbnailId])) {
                    $imageUuid = $this->importMediaFile($attachmentUrls[$thumbnailId], $options->imageDir, 'image', $io, $summary);
                }
            }

            $datePreached = $this->resolveTimestamp((string) $wp->post_date_gmt, (string) $wp->post_date);
            $aliasSource = trim((string) $wp->post_name);

            if ('' === $aliasSource) {
                $aliasSource = (string) $item->title;
            }

            $record = [
                'tstamp' => time(),
                'title' => (string) $item->title,
                'alias' => $this->ensureUniqueAlias('tl_sermon', $aliasSource),
                'date' => $datePreached,
                'description' => $description,
                'videoUrl' => $videoUrl,
                'mediaFiles' => [] !== $mediaUuids ? serialize(array_values(array_unique($mediaUuids))) : null,
                'attachments' => [] !== $attachmentUuids ? serialize(array_values(array_unique($attachmentUuids))) : null,
                'image' => $imageUuid,
                'speakers' => [] !== $speakerIds ? serialize(array_values(array_unique($speakerIds))) : null,
                'series' => $seriesId,
                'type' => $typeId,
                'visibility' => $options->defaultVisibility->value,
                'published' => 'publish' === (string) $wp->status ? 1 : 0,
            ];

            if ($options->dryRun) {
                ++$summary['sermons'];
                continue;
            }

            $this->connection->insert('tl_sermon', $record);
            ++$summary['sermons'];
        }

        return $summary;
    }

    private function loadXml(string $filePath): \SimpleXMLElement
    {
        $contents = file_get_contents($filePath);

        if (false === $contents) {
            throw new \RuntimeException(sprintf('Die Datei "%s" konnte nicht gelesen werden.', $filePath));
        }

        $contents = $this->normalizeXmlEntities($contents);

        $previousUseInternalErrors = libxml_use_internal_errors(true);
        libxml_clear_errors();

        try {
            $xml = simplexml_load_string($contents, \SimpleXMLElement::class, \LIBXML_NOCDATA | \LIBXML_PARSEHUGE);

            if ($xml instanceof \SimpleXMLElement) {
                return $xml;
            }

            $message = sprintf('Die Datei "%s" konnte nicht als WXR/XML gelesen werden.', $filePath);
            $errors = libxml_get_errors();

            if ([] !== $errors) {
                $firstError = $errors[0];
                $message = sprintf(
                    'Die Datei "%s" konnte nicht als WXR/XML gelesen werden: %s in Zeile %d, Spalte %d.',
                    $filePath,
                    trim($firstError->message),
                    $firstError->line,
                    $firstError->column,
                );
            }

            throw new \RuntimeException($message);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousUseInternalErrors);
        }
    }

    private function normalizeXmlEntities(string $contents): string
    {
        return preg_replace_callback(
            '/&([A-Za-z][A-Za-z0-9]+);/',
            static function (array $matches): string {
                static $xmlEntities = [
                    'amp' => true,
                    'lt' => true,
                    'gt' => true,
                    'quot' => true,
                    'apos' => true,
                ];

                $entity = $matches[1];

                if (isset($xmlEntities[$entity])) {
                    return $matches[0];
                }

                $decoded = html_entity_decode($matches[0], \ENT_QUOTES | \ENT_HTML5, 'UTF-8');

                if ($decoded !== $matches[0]) {
                    return $decoded;
                }

                return '&amp;'.$entity.';';
            },
            $contents,
        ) ?? $contents;
    }

    private function resetData(ImportOptions $options, SymfonyStyle $io): void
    {
        $tables = [
            'tl_sermon',
            'tl_sermon_speaker',
            'tl_sermon_series',
            'tl_sermon_type',
        ];

        if ($options->dryRun) {
            $io->note('Dry-Run: bestehende Predigt-Daten würden vor dem Import gelöscht.');

            return;
        }

        foreach ($tables as $table) {
            $this->connection->executeStatement(sprintf('DELETE FROM %s', $table));
        }
    }

    /**
     * @return array<string, string>
     */
    private function extractAttachmentUrls(\SimpleXMLElement $channel, string $wpNamespace): array
    {
        $attachments = [];

        foreach ($channel->item as $item) {
            $wp = $item->children($wpNamespace);

            if ('attachment' !== (string) $wp->post_type) {
                continue;
            }

            $attachmentUrl = trim((string) $wp->attachment_url);
            $postId = trim((string) $wp->post_id);

            if ('' !== $attachmentUrl && '' !== $postId) {
                $attachments[$postId] = $attachmentUrl;
            }
        }

        return $attachments;
    }

    /**
     * @return array<string, array<string, int>>
     */
    private function importTerms(\SimpleXMLElement $channel, string $wpNamespace, array $attachmentUrls, ImportOptions $options, SymfonyStyle $io, array &$summary): array
    {
        $maps = [
            'wpfc_preacher' => [],
            'wpfc_sermon_series' => [],
            'wpfc_service_type' => [],
        ];

        foreach ($channel->children($wpNamespace)->term as $term) {
            $taxonomy = (string) $term->term_taxonomy;

            if (!isset($maps[$taxonomy])) {
                continue;
            }

            $slug = trim((string) $term->term_slug);
            $name = trim((string) $term->term_name);
            $description = trim((string) $term->term_description);
            $imageUuid = null;

            if ($options->importMedia && !$options->dryRun && 'wpfc_sermon_series' === $taxonomy) {
                foreach ($term->children($wpNamespace)->termmeta as $termMeta) {
                    if ('sm_term_image_id' !== trim((string) $termMeta->meta_key)) {
                        continue;
                    }

                    $attachmentId = trim((string) $termMeta->meta_value);

                    if (isset($attachmentUrls[$attachmentId])) {
                        $imageUuid = $this->importMediaFile($attachmentUrls[$attachmentId], $options->imageDir, 'image', $io, $summary);
                    }
                }
            }

            $id = match ($taxonomy) {
                'wpfc_preacher' => $this->insertSpeaker($name, $slug, 0, $options),
                'wpfc_sermon_series' => $this->insertSeries($name, $slug, $description, $imageUuid, $options),
                'wpfc_service_type' => $this->insertType($name, $slug, $description, $options),
                default => null,
            };

            if (null === $id) {
                continue;
            }

            $maps[$taxonomy][$slug] = $id;

            match ($taxonomy) {
                'wpfc_preacher' => ++$summary['speakers'],
                'wpfc_sermon_series' => ++$summary['series'],
                'wpfc_service_type' => ++$summary['types'],
                default => null,
            };
        }

        return $maps;
    }

    /**
     * @return array<string, list<string>>
     */
    private function extractPostMeta(\SimpleXMLElement $item, string $wpNamespace): array
    {
        $meta = [];

        foreach ($item->children($wpNamespace)->postmeta as $postMeta) {
            $key = trim((string) $postMeta->meta_key);
            $value = trim((string) $postMeta->meta_value);

            if ('' === $key) {
                continue;
            }

            $meta[$key] ??= [];
            $meta[$key][] = $value;
        }

        return $meta;
    }

    /**
     * @return array<string, array<string, string>>
     */
    private function extractTaxonomyMap(\SimpleXMLElement $item): array
    {
        $taxonomies = [];

        foreach ($item->category as $category) {
            $attributes = $category->attributes();
            $taxonomy = trim((string) ($attributes['domain'] ?? ''));
            $slug = trim((string) ($attributes['nicename'] ?? ''));

            if ('' === $taxonomy || '' === $slug) {
                continue;
            }

            $taxonomies[$taxonomy] ??= [];
            $taxonomies[$taxonomy][$slug] = trim((string) $category);
        }

        return $taxonomies;
    }

    /**
     * @param array<string, array<string, int>> $termMaps
     * @param array<string, string>             $terms
     * @param callable(string, string): int     $creator
     */
    private function resolveSingleTaxonomyId(string $taxonomy, array $terms, array &$termMaps, ImportOptions $options, array &$summary, callable $creator, SymfonyStyle $io): int
    {
        if ([] === $terms) {
            return 0;
        }

        if (\count($terms) > 1) {
            $io->warning(sprintf('Mehrere Begriffe für %s gefunden, es wird der erste verwendet.', $taxonomy));
            ++$summary['warnings'];
        }

        $slug = (string) array_key_first($terms);
        $name = (string) reset($terms);

        if (isset($termMaps[$taxonomy][$slug])) {
            return $termMaps[$taxonomy][$slug];
        }

        $id = $creator($name, $slug);
        $termMaps[$taxonomy][$slug] = $id;

        if ('wpfc_sermon_series' === $taxonomy) {
            ++$summary['series'];
        } elseif ('wpfc_service_type' === $taxonomy) {
            ++$summary['types'];
        }

        return $id;
    }

    private function insertSpeaker(string $name, string $slug, int $member, ImportOptions $options): int
    {
        $data = [
            'tstamp' => time(),
            'name' => $name,
            'alias' => $this->ensureUniqueAlias('tl_sermon_speaker', '' !== $slug ? $slug : $name),
            'member' => $member,
        ];

        if ($options->dryRun) {
            return 0;
        }

        $this->connection->insert('tl_sermon_speaker', $data);

        return (int) $this->connection->lastInsertId();
    }

    private function insertSeries(string $title, string $slug, string $description, ?string $imageUuid, ImportOptions $options): int
    {
        $data = [
            'tstamp' => time(),
            'title' => $title,
            'alias' => $this->ensureUniqueAlias('tl_sermon_series', '' !== $slug ? $slug : $title),
            'description' => $description,
            'image' => $imageUuid,
        ];

        if ($options->dryRun) {
            return 0;
        }

        $this->connection->insert('tl_sermon_series', $data);

        return (int) $this->connection->lastInsertId();
    }

    private function insertType(string $name, string $slug, string $description, ImportOptions $options): int
    {
        $data = [
            'tstamp' => time(),
            'name' => $name,
            'alias' => $this->ensureUniqueAlias('tl_sermon_type', '' !== $slug ? $slug : $name),
            'description' => $description,
        ];

        if ($options->dryRun) {
            return 0;
        }

        $this->connection->insert('tl_sermon_type', $data);

        return (int) $this->connection->lastInsertId();
    }

    private function resolveTimestamp(string $gmtDate, string $localDate): int
    {
        foreach ([$gmtDate, $localDate] as $date) {
            if ('' === trim($date) || '0000-00-00 00:00:00' === $date) {
                continue;
            }

            $timestamp = strtotime($date);

            if (false !== $timestamp) {
                return $timestamp;
            }
        }

        return time();
    }

    private function importMediaFile(string $url, string $targetDir, string $fallbackPrefix, SymfonyStyle $io, array &$summary): ?string
    {
        $url = trim($url);

        if ('' === $url) {
            return null;
        }

        if (isset($this->mediaCache[$url])) {
            return $this->mediaCache[$url];
        }

        $relativeTargetDir = $this->normalizeTargetDir($targetDir);

        if (!$this->filesStorage->directoryExists($relativeTargetDir)) {
            $this->filesStorage->createDirectory($relativeTargetDir);
        }

        $targetFileName = $this->buildTargetFileName($url, $fallbackPrefix);
        $relativeTargetPath = $relativeTargetDir.'/'.$targetFileName;

        if (!$this->filesStorage->fileExists($relativeTargetPath)) {
            $source = @fopen($url, 'rb');

            if (false === $source) {
                $io->warning(sprintf('Medien-Datei "%s" konnte nicht geladen werden.', $url));
                ++$summary['warnings'];

                return null;
            }

            try {
                $this->filesStorage->writeStream($relativeTargetPath, $source);
            } finally {
                fclose($source);
            }
        }

        $item = $this->filesStorage->get($relativeTargetPath);

        if (null === $item || null === ($uuid = $item->getUuid())) {
            throw new \RuntimeException(sprintf('Für die importierte Datei "%s" konnte keine UUID ermittelt werden.', $relativeTargetPath));
        }

        $this->mediaCache[$url] = $uuid->toRfc4122();

        return $this->mediaCache[$url];
    }

    private function normalizeTargetDir(string $directory): string
    {
        $directory = trim($directory);

        if ('' === $directory) {
            throw new \RuntimeException('Ein Zielordner darf nicht leer sein.');
        }

        $directory = trim(str_replace('\\', '/', $directory), '/');
        $uploadPath = trim((string) $this->parameterBag->get('contao.upload_path'), '/');

        if ('' !== $uploadPath) {
            if ($directory === $uploadPath) {
                throw new \RuntimeException('Der Zielordner darf nicht dem Upload-Root entsprechen.');
            }

            if (str_starts_with($directory, $uploadPath.'/')) {
                $directory = substr($directory, \strlen($uploadPath) + 1);
            }
        }

        return $directory;
    }

    private function buildTargetFileName(string $url, string $fallbackPrefix): string
    {
        $path = (string) parse_url($url, \PHP_URL_PATH);
        $basename = basename($path);
        $extension = strtolower(pathinfo($basename, \PATHINFO_EXTENSION));
        $name = pathinfo($basename, \PATHINFO_FILENAME);

        if ('' === $name || '.' === $name) {
            $name = $fallbackPrefix;
        }

        $sanitized = StringUtil::generateAlias($name);

        if ('' === $sanitized) {
            $sanitized = $fallbackPrefix;
        }

        $hash = substr(sha1($url), 0, 8);

        if ('' === $extension) {
            return sprintf('%s-%s', $sanitized, $hash);
        }

        return sprintf('%s-%s.%s', $sanitized, $hash, $extension);
    }

    private function looksLikeDownloadableFile(string $value): bool
    {
        $path = (string) parse_url($value, \PHP_URL_PATH);
        $extension = strtolower(pathinfo($path, \PATHINFO_EXTENSION));

        return \in_array($extension, ['mp4', 'm4v', 'webm', 'ogv', 'mov'], true);
    }

    private function ensureUniqueAlias(string $table, string $value): string
    {
        $alias = StringUtil::generateAlias($value);

        if ('' === $alias) {
            $alias = 'item';
        }

        $candidate = $alias;
        $suffix = 2;

        while (false !== $this->connection->fetchOne(sprintf('SELECT id FROM %s WHERE BINARY alias = BINARY ?', $table), [$candidate])) {
            $candidate = $alias.'-'.$suffix;
            ++$suffix;
        }

        return $candidate;
    }
}
