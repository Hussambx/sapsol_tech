<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class AgentController extends Controller
{
    /**
     * Upload a resume file (PDF/DOC/DOCX/TXT)
     * Always saves as "current_resume.ext"
     * FOR DEMO PURPOSES JUST SAVES 1 RESUME AT A TIME 
     */
    public function upload(Request $request)
    {
        $request->validate([
            'resume' => 'required|file|mimes:pdf,doc,docx,txt'
        ]);

        // Only one resume should exist at a time for the demo; clear previous uploads.
        $existing = Storage::files('resumes');

        if (!empty($existing)) {
            Storage::delete($existing);
        }

        $file = $request->file('resume');

        // Store as a fixed file name for simplicity
        $extension = $file->getClientOriginalExtension();
        $filename = 'current_resume.' . $extension;

        $path = $file->storeAs('resumes', $filename);

        return response()->json([
            'message' => 'Resume uploaded successfully',
            'path' => $path
        ]);
    }

    /**
     * Match the uploaded resume using the Python AI Agent
     */
    public function match()
    {
        // Look for the latest "current_resume.*" file
        $files = Storage::files('resumes');

        $current = collect($files)->first(fn ($file) => str_contains($file, 'current_resume.'));

        if (!$current) {
            return response()->json([
                'error' => 'No resume uploaded yet.'
            ], 400);
        }

        $text = $this->extractResumeText($current);

        if ($text === null) {
            return response()->json([
                'error' => 'Unable to parse resume file. Please upload a valid TXT, DOC, DOCX or PDF.'
            ], 422);
        }

        // Send the resume text to your Python FastAPI agent
$response = Http::post('http://localhost:5000/agent', [
            'text' => $text
        ]);

        if ($response->failed()) {
            return response()->json([
                'error' => 'AI agent failed',
                'details' => $response->body()
            ], 500);
        }

        return $response->json();
    }

    /**
     * Convert the stored resume into plain text the AI agent can consume.
     */
    protected function extractResumeText(string $storagePath): ?string
    {
        $fullPath = Storage::path($storagePath);

        if (!is_file($fullPath) || !is_readable($fullPath)) {
            return null;
        }

        $extension = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));

        return match ($extension) {
            'txt' => $this->normalizeWhitespace(Storage::get($storagePath)),
            'docx' => $this->extractFromDocx($fullPath),
            'doc' => $this->extractFromDoc($fullPath),
            'pdf' => $this->extractFromPdf($fullPath),
            default => null,
        };
    }

    protected function normalizeWhitespace(?string $text): ?string
    {
        if ($text === null) {
            return null;
        }

        $collapsed = preg_replace('/\s+/u', ' ', trim($text));

        return $collapsed === '' ? null : $collapsed;
    }

    protected function extractFromDocx(string $fullPath): ?string
    {
        $zip = new \ZipArchive();

        if ($zip->open($fullPath) !== true) {
            return null;
        }

        $index = $zip->locateName('word/document.xml');

        if ($index === false) {
            $zip->close();
            return null;
        }

        $xml = $zip->getFromIndex($index);
        $zip->close();

        if ($xml === false) {
            return null;
        }

        $text = strip_tags($xml);
        $decoded = html_entity_decode($text, ENT_QUOTES | ENT_XML1, 'UTF-8');

        return $this->normalizeWhitespace($decoded);
    }

    protected function extractFromDoc(string $fullPath): ?string
    {
        $content = @file_get_contents($fullPath);

        if ($content === false) {
            return null;
        }

        // Strip binary noise and keep only readable characters
        $filtered = preg_replace('/[^A-Za-z0-9\\x20\\x0D\\x0A\\x2E\\x2C\\x3B\\x3A\\x2D]/', ' ', $content);

        return $this->normalizeWhitespace($filtered);
    }

    protected function extractFromPdf(string $fullPath): ?string
    {
        $content = @file_get_contents($fullPath);

        if ($content === false) {
            return null;
        }

        $texts = [];

        if (preg_match_all('/stream(.*?)endstream/s', $content, $streams)) {
            foreach ($streams[1] as $stream) {
                $decoded = $this->decodePdfStream($stream);
                $extracted = $this->extractTextObjects($decoded);

                if ($extracted !== '') {
                    $texts[] = $extracted;
                }
            }
        } else {
            $texts[] = $this->extractTextObjects($content);
        }

        if (empty($texts)) {
            return null;
        }

        return $this->normalizeWhitespace(implode("\n", $texts));
    }

    protected function decodePdfStream(string $stream): string
    {
        $stream = ltrim($stream, "\r\n");

        $decoded = @gzuncompress($stream);

        if ($decoded !== false) {
            return $decoded;
        }

        $decoded = @gzdecode($stream);

        if ($decoded !== false) {
            return $decoded;
        }

        return $stream;
    }

    /**
     * Best-effort text object extraction from a PDF stream.
     */
    protected function extractTextObjects(string $content): string
    {
        $text = '';
        $inTextObject = false;
        $inParentheses = false;
        $buffer = '';
        $length = strlen($content);

        for ($i = 0; $i < $length; $i++) {
            $char = $content[$i];
            $next = $content[$i + 1] ?? '';

            if (!$inTextObject) {
                if ($char === 'B' && $next === 'T') {
                    $inTextObject = true;
                    $i++;
                }

                continue;
            }

            if ($char === 'E' && $next === 'T') {
                if ($buffer !== '') {
                    $text .= $buffer . "\n";
                    $buffer = '';
                }

                $inTextObject = false;
                $i++;

                continue;
            }

            if (!$inParentheses && $char === '(') {
                $inParentheses = true;
                continue;
            }

            if ($inParentheses) {
                if ($char === '\\') {
                    $i++;

                    if ($i >= $length) {
                        break;
                    }

                    $escaped = $content[$i];

                    $buffer .= match ($escaped) {
                        'n' => "\n",
                        'r' => "\r",
                        't' => "\t",
                        'b' => "\b",
                        'f' => "\f",
                        '(' => '(',
                        ')' => ')',
                        '\\' => '\\',
                        default => $escaped,
                    };

                    continue;
                }

                if ($char === ')') {
                    $inParentheses = false;
                    $text .= $buffer;
                    $buffer = '';
                    continue;
                }

                $buffer .= $char;
            }
        }

        return trim($text);
    }
}
