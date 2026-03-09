<?php

namespace App\Http\Controllers;

use App\Exceptions\DuplicateDocumentException;
use App\Models\Document;
use App\Services\DocumentProcessor;
use App\Services\Search\MeilisearchSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DocumentController extends Controller
{
    public function __construct(
        private readonly DocumentProcessor $documentProcessor,
        private readonly MeilisearchSearch $meilisearchSearch
    ) {}

    /**
     * List all documents. Optionally filter by title.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Document::query()->orderBy('created_at', 'desc');

        $search = $request->input('search');
        if (is_string($search) && trim($search) !== '') {
            $query->where('title', 'like', '%'.trim($search).'%');
        }

        $documents = $query->get();

        return response()->json([
            'data' => $documents,
        ]);
    }

    /**
     * Create a new document.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
        ]);

        try {
            $document = $this->documentProcessor->processDocument(
                $validated['title'],
                $validated['content']
            );
        } catch (DuplicateDocumentException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'data' => $document,
            'message' => 'Document created successfully',
        ], 201);
    }

    /**
     * Get a single document.
     */
    public function show(Document $document): JsonResponse
    {
        return response()->json([
            'data' => $document,
        ]);
    }

    /**
     * Delete a document.
     */
    public function destroy(Document $document): JsonResponse
    {
        $this->documentProcessor->removeDocument($document);

        return response()->json([
            'message' => 'Document deleted successfully',
        ]);
    }

    /**
     * Bulk upload documents from file (JSON, CSV, or plain text).
     */
    public function bulkUpload(Request $request): JsonResponse
    {
        $request->validate([
            'file' => 'required|file|mimes:txt,csv,json',
        ]);

        $file = $request->file('file');
        $extension = $file->getClientOriginalExtension();
        $content = file_get_contents($file->getRealPath());

        $documents = [];
        $errors = [];

        if ($extension === 'json') {
            $data = json_decode($content, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                return response()->json([
                    'message' => 'Invalid JSON file',
                ], 422);
            }
            $documents = is_array($data) ? $data : (isset($data['documents']) ? $data['documents'] : [$data]);
        } elseif ($extension === 'csv') {
            $lines = str_getcsv($content, "\n");
            $header = str_getcsv(array_shift($lines) ?? '');
            $titleIndex = array_search('title', array_map('strtolower', $header)) ?? 0;
            $contentIndex = array_search('content', array_map('strtolower', $header)) ?? 1;

            foreach ($lines as $line) {
                $row = str_getcsv($line);
                if (count($row) >= 2) {
                    $documents[] = [
                        'title' => $row[$titleIndex] ?? $row[0],
                        'content' => $row[$contentIndex] ?? $row[1],
                    ];
                }
            }
        } else {
            $documents = [[
                'title' => $file->getClientOriginalName(),
                'content' => $content,
            ]];
        }

        $created = [];
        foreach ($documents as $doc) {
            $title = $doc['title'] ?? $doc['name'] ?? 'Untitled';
            $docContent = $doc['content'] ?? $doc['body'] ?? '';

            if (empty($docContent)) {
                $errors[] = "Skipped '{$title}': empty content";
                continue;
            }

            try {
                $created[] = $this->documentProcessor->processDocument($title, $docContent);
            } catch (DuplicateDocumentException $e) {
                $errors[] = "Skipped '{$title}': duplicate content";
            } catch (\Exception $e) {
                $errors[] = "Failed '{$title}': ".$e->getMessage();
            }
        }

        return response()->json([
            'data' => $created,
            'message' => count($created).' document(s) created',
            'errors' => $errors,
        ], 201);
    }

    /**
     * Sync all documents to Meilisearch index.
     */
    public function syncToMeilisearch(): JsonResponse
    {
        if (! $this->meilisearchSearch->isAvailable()) {
            return response()->json([
                'message' => 'Meilisearch is not available. Ensure it is running at '.config('scout.meilisearch.host'),
                'success' => false,
            ], 503);
        }

        $documents = Document::all();
        $success = $this->meilisearchSearch->indexDocuments($documents);

        return response()->json([
            'message' => $success ? 'All documents synced to Meilisearch' : 'Sync failed',
            'count' => $documents->count(),
            'success' => $success,
        ]);
    }
}
