<?php

namespace App\Services\Manual;

use App\Models\ManualDocument;
use App\Models\ManualDocumentPage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Smalot\PdfParser\Config;
use Smalot\PdfParser\Parser;

/**
 * Extracts text page-by-page from AMM / IPC / CMM PDFs stored in private storage,
 * indexes pages into SQLite FTS5 (with normalized LIKE fallback), and runs fast snippet queries.
 */
class ManualPdfIndexerService
{
    /**
     * Verify that the given absolute file starts with valid PDF magic bytes (%PDF-).
     */
    public function isValidPdfFile(string $absolutePath): bool
    {
        if (! is_file($absolutePath) || ! is_readable($absolutePath)) {
            return false;
        }

        $handle = @fopen($absolutePath, 'rb');
        if (! $handle) {
            return false;
        }
        $header = fread($handle, 1024);
        fclose($handle);

        return is_string($header) && str_contains($header, '%PDF-');
    }

    /**
     * Extract text per page from the document's private PDF and populate the search index.
     */
    public function indexDocument(ManualDocument $document): ManualDocument
    {
        if (! $document->fileExists()) {
            $document->update([
                'status' => 'failed',
                'index_notes' => 'File PDF tidak ditemukan di private storage.',
            ]);

            return $document->refresh();
        }

        $absolutePath = Storage::disk('local')->path($document->file_path);
        if (! $this->isValidPdfFile($absolutePath)) {
            $document->update([
                'status' => 'failed',
                'index_notes' => 'Signature file bukan PDF valid (%PDF- tidak ditemukan).',
            ]);

            return $document->refresh();
        }

        try {
            @set_time_limit(180);

            $config = new Config;
            $config->setRetainImageContent(false);
            $parser = new Parser([], $config);
            $pdf = $parser->parseFile($absolutePath);
            $pages = $pdf->getPages();

            $pageCount = count($pages);
            $extractedRows = [];
            $indexedPages = 0;

            foreach ($pages as $idx => $page) {
                $pageNumber = $idx + 1;
                try {
                    $rawText = (string) $page->getText();
                } catch (\Throwable) {
                    $rawText = '';
                }

                $clean = $this->cleanText($rawText);
                if ($clean !== '') {
                    $indexedPages++;
                }

                $extractedRows[] = [
                    'manual_document_id' => $document->id,
                    'page_number' => $pageNumber,
                    'content' => $clean,
                    'content_normalized' => mb_strtolower($clean),
                ];
            }

            DB::transaction(function () use ($document, $extractedRows, $pageCount, $indexedPages): void {
                ManualDocumentPage::where('manual_document_id', $document->id)->delete();
                $this->deleteFtsRows($document->id);

                $now = now();
                foreach (array_chunk($extractedRows, 100) as $chunk) {
                    $insertPayload = array_map(static fn (array $r): array => [
                        'manual_document_id' => $r['manual_document_id'],
                        'page_number' => $r['page_number'],
                        'content' => $r['content'],
                        'content_normalized' => $r['content_normalized'],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ], $chunk);
                    DB::table('manual_document_pages')->insert($insertPayload);
                }

                if ($this->hasFtsTable()) {
                    foreach ($extractedRows as $row) {
                        if ($row['content'] === '') {
                            continue;
                        }
                        DB::insert(
                            'INSERT INTO manual_document_pages_fts (content, manual_document_id, page_number) VALUES (?, ?, ?)',
                            [$row['content'], $row['manual_document_id'], $row['page_number']]
                        );
                    }
                }

                $status = $indexedPages > 0 ? 'indexed' : 'empty_text';
                $notes = $indexedPages > 0
                    ? "Berhasil mengindeks {$indexedPages} dari {$pageCount} halaman."
                    : 'PDF tersimpan, namun tidak ditemukan lapisan teks (kemungkinan hasil scan gambar). Tetap dapat dicari berdasarkan judul/ATA/nomor dokumen.';

                $document->update([
                    'page_count' => $pageCount,
                    'indexed_pages' => $indexedPages,
                    'status' => $status,
                    'index_notes' => $notes,
                ]);
            });
        } catch (\Throwable $e) {
            Log::warning('Manual PDF indexing failed', [
                'manual_document_id' => $document->id,
                'error' => $e->getMessage(),
            ]);

            $document->update([
                'status' => 'failed',
                'index_notes' => 'PDF tersimpan namun ekstraksi teks gagal (file terenkripsi atau format khusus).',
            ]);
        }

        return $document->refresh();
    }

    /**
     * Remove a ManualDocument along with its FTS rows and private PDF file.
     */
    public function deleteDocument(ManualDocument $document): void
    {
        $path = (string) $document->file_path;

        DB::transaction(function () use ($document): void {
            $this->deleteFtsRows($document->id);
            $document->delete();
        });

        if (str_starts_with($path, 'manuals/') && ! str_contains($path, '..')) {
            Storage::disk('local')->delete($path);
        }
    }

    /**
     * Full-text query across all indexed AMM / IPC / CMM PDF pages and document metadata.
     *
     * @return array{
     *     hits: array<int, array{
     *         document_id: int,
     *         doc_type: string,
     *         title: string,
     *         aircraft_type: string,
     *         ata_chapter: ?string,
     *         document_no: ?string,
     *         revision_no: ?string,
     *         page_number: int,
     *         page_count: int,
     *         snippet_segments: array<int, array{text: string, match: bool}>,
     *         match_source: string
     *     }>,
     *     total: int
     * }
     */
    public function search(
        string $queryText,
        string $docType = '',
        string $aircraftType = '',
        string $ataChapter = '',
        int $limit = 40
    ): array {
        $terms = $this->extractTerms($queryText);
        if ($terms === []) {
            return ['hits' => [], 'total' => 0];
        }

        $docQuery = ManualDocument::query()
            ->when($docType !== '', fn ($q) => $q->where('doc_type', $docType))
            ->when($aircraftType !== '', fn ($q) => $q->where('aircraft_type', $aircraftType))
            ->when($ataChapter !== '', fn ($q) => $q->where('ata_chapter', 'like', '%'.$this->escapeLike($ataChapter).'%'));

        $matchingDocIds = $docQuery->pluck('id')->all();
        if ($matchingDocIds === []) {
            return ['hits' => [], 'total' => 0];
        }

        $docsById = ManualDocument::whereIn('id', $matchingDocIds)->get()->keyBy('id');
        $hits = [];
        $seenKeys = [];

        // 1. Primary: SQLite FTS5 page-level search (fast & BM25-ranked)
        if ($this->hasFtsTable()) {
            $ftsMatch = $this->buildFtsQuery($terms);
            if ($ftsMatch !== '') {
                try {
                    $placeholders = implode(', ', array_fill(0, count($matchingDocIds), '?'));
                    $rows = DB::select(
                        "SELECT manual_document_id, page_number, content
                         FROM manual_document_pages_fts
                         WHERE manual_document_pages_fts MATCH ?
                           AND manual_document_id IN ({$placeholders})
                         ORDER BY bm25(manual_document_pages_fts)
                         LIMIT ?",
                        array_merge([$ftsMatch], $matchingDocIds, [$limit])
                    );

                    foreach ($rows as $row) {
                        $doc = $docsById->get((int) $row->manual_document_id);
                        if (! $doc) {
                            continue;
                        }
                        $key = $doc->id.':'.(int) $row->page_number;
                        if (isset($seenKeys[$key])) {
                            continue;
                        }
                        $seenKeys[$key] = true;

                        $hits[] = [
                            'document_id' => $doc->id,
                            'doc_type' => $doc->doc_type,
                            'title' => $doc->title,
                            'aircraft_type' => $doc->aircraft_type,
                            'ata_chapter' => $doc->ata_chapter,
                            'document_no' => $doc->document_no,
                            'revision_no' => $doc->revision_no,
                            'page_number' => (int) $row->page_number,
                            'page_count' => (int) $doc->page_count,
                            'snippet_segments' => $this->buildSnippetSegments((string) $row->content, $terms),
                            'match_source' => 'isi_pdf',
                        ];
                    }
                } catch (\Throwable) {
                    // Fall through to LIKE query below
                }
            }
        }

        // 2. Fallback / Supplement: normalized LIKE query (catches punctuation/hyphenated P/Ns like 25-21-01 or P/N 123-456)
        if (count($hits) < $limit) {
            $remaining = $limit - count($hits);
            $pageQuery = ManualDocumentPage::query()
                ->whereIn('manual_document_id', $matchingDocIds);

            foreach ($terms as $term) {
                $pageQuery->where('content_normalized', 'like', '%'.$this->escapeLike(mb_strtolower($term)).'%');
            }

            foreach ($pageQuery->orderBy('manual_document_id')->orderBy('page_number')->limit($remaining)->get() as $page) {
                $doc = $docsById->get((int) $page->manual_document_id);
                if (! $doc) {
                    continue;
                }
                $key = $doc->id.':'.$page->page_number;
                if (isset($seenKeys[$key])) {
                    continue;
                }
                $seenKeys[$key] = true;

                $hits[] = [
                    'document_id' => $doc->id,
                    'doc_type' => $doc->doc_type,
                    'title' => $doc->title,
                    'aircraft_type' => $doc->aircraft_type,
                    'ata_chapter' => $doc->ata_chapter,
                    'document_no' => $doc->document_no,
                    'revision_no' => $doc->revision_no,
                    'page_number' => (int) $page->page_number,
                    'page_count' => (int) $doc->page_count,
                    'snippet_segments' => $this->buildSnippetSegments((string) $page->content, $terms),
                    'match_source' => 'isi_pdf',
                ];
            }
        }

        // 3. Metadata match fallback (title, ATA chapter, document number — useful for scanned PDFs without text layer)
        if (count($hits) < $limit) {
            foreach ($docsById as $doc) {
                $metaBlob = mb_strtolower(implode(' ', array_filter([
                    $doc->doc_type,
                    $doc->title,
                    $doc->aircraft_type,
                    $doc->ata_chapter,
                    $doc->document_no,
                    $doc->revision_no,
                    $doc->original_filename,
                ])));

                $allMatch = true;
                foreach ($terms as $term) {
                    if (! str_contains($metaBlob, mb_strtolower($term))) {
                        $allMatch = false;
                        break;
                    }
                }

                if (! $allMatch) {
                    continue;
                }

                $alreadyHasDoc = false;
                foreach ($hits as $h) {
                    if ($h['document_id'] === $doc->id) {
                        $alreadyHasDoc = true;
                        break;
                    }
                }
                if ($alreadyHasDoc) {
                    continue;
                }

                $summary = trim(implode(' · ', array_filter([
                    $doc->document_no ? 'Doc No: '.$doc->document_no : null,
                    $doc->ata_chapter ? 'ATA '.$doc->ata_chapter : null,
                    $doc->revision_no ? 'Rev '.$doc->revision_no : null,
                    $doc->original_filename,
                ])));

                $hits[] = [
                    'document_id' => $doc->id,
                    'doc_type' => $doc->doc_type,
                    'title' => $doc->title,
                    'aircraft_type' => $doc->aircraft_type,
                    'ata_chapter' => $doc->ata_chapter,
                    'document_no' => $doc->document_no,
                    'revision_no' => $doc->revision_no,
                    'page_number' => 1,
                    'page_count' => (int) $doc->page_count,
                    'snippet_segments' => $this->buildSnippetSegments($summary, $terms),
                    'match_source' => 'metadata',
                ];

                if (count($hits) >= $limit) {
                    break;
                }
            }
        }

        return [
            'hits' => $hits,
            'total' => count($hits),
        ];
    }

    /**
     * Produce XSS-safe highlighted snippet segments (no raw HTML needed in Blade).
     *
     * @param  array<int, string>  $terms
     * @return array<int, array{text: string, match: bool}>
     */
    public function buildSnippetSegments(string $content, array $terms, int $maxLength = 260): array
    {
        $clean = trim(preg_replace('/\s+/u', ' ', $content) ?? '');
        if ($clean === '') {
            return [];
        }

        $lower = mb_strtolower($clean);
        $firstPos = null;
        foreach ($terms as $term) {
            $pos = mb_stripos($lower, mb_strtolower($term));
            if ($pos !== false && ($firstPos === null || $pos < $firstPos)) {
                $firstPos = $pos;
            }
        }

        $start = $firstPos !== null ? max(0, $firstPos - 80) : 0;
        $excerpt = mb_substr($clean, $start, $maxLength);
        if ($start > 0) {
            $excerpt = '…'.$excerpt;
        }
        if ($start + $maxLength < mb_strlen($clean)) {
            $excerpt .= '…';
        }

        $quotedTerms = array_map(static fn (string $t): string => preg_quote($t, '/'), $terms);
        $pattern = '/('.implode('|', $quotedTerms).')/iu';
        $parts = preg_split($pattern, $excerpt, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
        if (! is_array($parts)) {
            return [['text' => $excerpt, 'match' => false]];
        }

        $lowerTerms = array_map(static fn (string $t): string => mb_strtolower($t), $terms);
        $segments = [];
        foreach ($parts as $part) {
            $segments[] = [
                'text' => $part,
                'match' => in_array(mb_strtolower($part), $lowerTerms, true),
            ];
        }

        return $segments;
    }

    /**
     * @return array<int, string>
     */
    private function extractTerms(string $queryText): array
    {
        $raw = preg_split('/\s+/u', trim($queryText), -1, PREG_SPLIT_NO_EMPTY);
        if (! is_array($raw)) {
            return [];
        }

        $terms = [];
        foreach ($raw as $token) {
            $clean = trim($token);
            if ($clean !== '' && mb_strlen($clean) <= 80) {
                $terms[] = $clean;
            }
            if (count($terms) >= 8) {
                break;
            }
        }

        return array_values(array_unique($terms));
    }

    /**
     * Build a safe FTS5 MATCH expression by quoting each token cleanly.
     *
     * @param  array<int, string>  $terms
     */
    private function buildFtsQuery(array $terms): string
    {
        $safe = [];
        foreach ($terms as $term) {
            $token = str_replace('"', '', $term);
            if ($token !== '') {
                $safe[] = '"'.$token.'"*';
            }
        }

        return implode(' AND ', $safe);
    }

    private function cleanText(string $text): string
    {
        $normalized = preg_replace('/[^\P{C}\n\t]+/u', ' ', $text) ?? '';
        $normalized = preg_replace('/[ \t]+/u', ' ', $normalized) ?? '';
        $normalized = preg_replace('/\n{3,}/', "\n\n", $normalized) ?? '';

        return trim($normalized);
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }

    private function hasFtsTable(): bool
    {
        if (DB::getDriverName() !== 'sqlite') {
            return false;
        }

        try {
            $exists = DB::selectOne("SELECT name FROM sqlite_master WHERE type = 'table' AND name = 'manual_document_pages_fts'");

            return $exists !== null;
        } catch (\Throwable) {
            return false;
        }
    }

    private function deleteFtsRows(int $documentId): void
    {
        if (! $this->hasFtsTable()) {
            return;
        }

        try {
            DB::delete('DELETE FROM manual_document_pages_fts WHERE manual_document_id = ?', [$documentId]);
        } catch (\Throwable) {
            // Ignore FTS cleanup failures
        }
    }
}
