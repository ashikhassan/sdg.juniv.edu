<?php

namespace App\Services;

use DOMDocument;
use DOMXPath;
use Exception;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use ZipArchive;

class DocumentContentExtractor
{
    /**
     * Extract structured textual and media representation from an uploaded file.
     *
     * @return array{
     *     filename: string,
     *     mime: string,
     *     extension: string,
     *     extracted_text: string,
     *     title: ?string,
     *     base64: ?string,
     *     is_image: bool,
     *     is_pdf: bool
     * }
     */
    public function extractFromFile(UploadedFile $file): array
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $mime = $file->getMimeType() ?: 'application/octet-stream';
        $filename = $file->getClientOriginalName();
        $realPath = $file->getRealPath();

        $extractedText = '';
        $title = null;
        $base64 = null;
        $isImage = str_starts_with($mime, 'image/') || in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'gif']);
        $isPdf = $extension === 'pdf' || $mime === 'application/pdf';

        if ($isImage || $isPdf) {
            $base64 = base64_encode(file_get_contents($realPath));
        }

        if ($isPdf) {
            $extractedText = $this->extractTextFromPdf($realPath);
        } elseif ($extension === 'docx') {
            $extractedText = $this->extractTextFromDocx($realPath);
        } elseif ($extension === 'doc') {
            $extractedText = $this->extractTextFromLegacyDoc($realPath);
        } elseif (in_array($extension, ['txt', 'md', 'markdown', 'csv', 'json', 'rtf'])) {
            $extractedText = (string) file_get_contents($realPath);
        } elseif ($isImage) {
            $extractedText = $this->extractMetadataFromImage($realPath, $filename);
        }

        // Clean extracted text of excessive whitespace
        $cleanedText = $this->cleanText($extractedText);

        return [
            'filename' => $filename,
            'mime' => $mime,
            'extension' => $extension,
            'extracted_text' => $cleanedText,
            'title' => $title ?: pathinfo($filename, PATHINFO_FILENAME),
            'base64' => $base64,
            'is_image' => $isImage,
            'is_pdf' => $isPdf,
        ];
    }

    /**
     * Extract textual content and meta from a public web link.
     *
     * @return array{
     *     url: string,
     *     title: ?string,
     *     description: ?string,
     *     extracted_text: string
     * }
     */
    public function extractFromUrl(string $url): array
    {
        if (! Str::startsWith($url, ['http://', 'https://'])) {
            $url = 'https://'.$url;
        }

        try {
            $response = Http::timeout(12)
                ->withUserAgent('Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36')
                ->get($url);

            if (! $response->successful()) {
                throw new Exception("HTTP request failed with status {$response->status()}");
            }

            $html = $response->body();

            return $this->extractTextFromHtml($html, $url);
        } catch (Exception $e) {
            Log::warning("Failed to extract content from URL [{$url}]: ".$e->getMessage());

            return [
                'url' => $url,
                'title' => null,
                'description' => null,
                'extracted_text' => "Web link: {$url}. (Content could not be automatically downloaded: {$e->getMessage()})",
            ];
        }
    }

    /**
     * Extract text and metadata from HTML web page content.
     *
     * @return array{url: string, title: ?string, description: ?string, extracted_text: string}
     */
    public function extractTextFromHtml(string $html, string $url): array
    {
        $dom = new DOMDocument;
        // Suppress warnings for HTML5 quirks
        @$dom->loadHTML(mb_convert_encoding($html, 'HTML-ENTITIES', 'UTF-8'), LIBXML_NOERROR | LIBXML_NOWARNING);

        $xpath = new DOMXPath($dom);

        // Extract title
        $titleNode = $xpath->query('//title')->item(0);
        $title = $titleNode ? trim($titleNode->textContent) : null;

        $ogTitleNode = $xpath->query('//meta[@property="og:title"]/@content')->item(0);
        if ($ogTitleNode && ! empty(trim($ogTitleNode->nodeValue))) {
            $title = trim($ogTitleNode->nodeValue);
        }

        // Extract meta description
        $description = null;
        $ogDescNode = $xpath->query('//meta[@property="og:description"]/@content')->item(0);
        $metaDescNode = $xpath->query('//meta[@name="description"]/@content')->item(0);
        if ($ogDescNode && ! empty(trim($ogDescNode->nodeValue))) {
            $description = trim($ogDescNode->nodeValue);
        } elseif ($metaDescNode && ! empty(trim($metaDescNode->nodeValue))) {
            $description = trim($metaDescNode->nodeValue);
        }

        // Remove script, style, nav, footer, header tags
        $removeTags = ['script', 'style', 'nav', 'footer', 'header', 'aside', 'noscript', 'iframe', 'svg'];
        foreach ($removeTags as $tag) {
            $nodes = $dom->getElementsByTagName($tag);
            $toRemove = [];
            foreach ($nodes as $node) {
                $toRemove[] = $node;
            }
            foreach ($toRemove as $node) {
                $node->parentNode?->removeChild($node);
            }
        }

        // Target primary content containers if available
        $content = '';
        $mainNodes = $xpath->query('//main | //article | //div[contains(@class, "content") or contains(@class, "post") or contains(@class, "article")]');
        if ($mainNodes->length > 0) {
            foreach ($mainNodes as $node) {
                $content .= ' '.$node->textContent;
            }
        }

        if (blank($content)) {
            $body = $dom->getElementsByTagName('body')->item(0);
            $content = $body ? $body->textContent : $dom->textContent;
        }

        $cleaned = $this->cleanText($content);

        // Prepend meta description if found
        if ($description && ! Str::contains($cleaned, $description)) {
            $cleaned = "Summary: {$description}\n\n".$cleaned;
        }

        return [
            'url' => $url,
            'title' => $title,
            'description' => $description,
            'extracted_text' => Str::limit($cleaned, 12000, '... [truncated]'),
        ];
    }

    /**
     * Extract readable text from a DOCX file using ZipArchive.
     */
    protected function extractTextFromDocx(string $filePath): string
    {
        $zip = new ZipArchive;
        if ($zip->open($filePath) !== true) {
            return '';
        }

        $xmlIndex = $zip->locateName('word/document.xml');
        if ($xmlIndex === false) {
            $zip->close();

            return '';
        }

        $xmlContent = $zip->getFromIndex($xmlIndex);
        $zip->close();

        if (empty($xmlContent)) {
            return '';
        }

        // Replace paragraph and break tags with newlines
        $xmlContent = preg_replace('/<\/w:p>/', "\n", $xmlContent);
        $xmlContent = preg_replace('/<w:br[^>]*>/', "\n", $xmlContent);

        return strip_tags($xmlContent);
    }

    /**
     * Extract readable text from a legacy binary .doc file.
     */
    protected function extractTextFromLegacyDoc(string $filePath): string
    {
        $binary = file_get_contents($filePath);
        if ($binary === false) {
            return '';
        }

        // Extract printable ASCII & UTF-8 character sequences (length >= 4)
        if (preg_match_all('/[\x20-\x7E\xA0-\xFF]{4,}/', $binary, $matches)) {
            return implode(' ', $matches[0]);
        }

        return '';
    }

    /**
     * Extract stream text from a PDF file using pure PHP decompression.
     */
    protected function extractTextFromPdf(string $filePath): string
    {
        $content = file_get_contents($filePath);
        if ($content === false) {
            return '';
        }

        $text = '';

        // Extract and decompress FlateDecode streams
        if (preg_match_all('/stream[\r\n]+(.*?)[\r\n]+endstream/s', $content, $streamMatches)) {
            foreach ($streamMatches[1] as $stream) {
                $uncompressed = @gzuncompress($stream);
                if ($uncompressed === false) {
                    $uncompressed = @gzinflate($stream);
                }

                $data = $uncompressed !== false ? $uncompressed : $stream;

                // Extract text inside BT ... ET text blocks
                if (preg_match_all('/BT[\s\S]*?ET/', $data, $btMatches)) {
                    foreach ($btMatches[0] as $btBlock) {
                        // Extract parenthesized strings: (hello world) Tj
                        if (preg_match_all('/\((.*?)\)\s*(?:Tj|\'|")/s', $btBlock, $tMatches)) {
                            foreach ($tMatches[1] as $chunk) {
                                $text .= ' '.$this->decodePdfString($chunk);
                            }
                            $text .= "\n";
                        }
                        // Extract array elements: [(first) 10 (second)] TJ
                        if (preg_match_all('/\[(.*?)\]\s*TJ/s', $btBlock, $tjMatches)) {
                            foreach ($tjMatches[1] as $arrayContent) {
                                if (preg_match_all('/\((.*?)\)/s', $arrayContent, $chunkMatches)) {
                                    foreach ($chunkMatches[1] as $chunk) {
                                        $text .= ' '.$this->decodePdfString($chunk);
                                    }
                                }
                            }
                            $text .= "\n";
                        }
                    }
                }
            }
        }

        // If decompression found very little, look for uncompressed literal text chunks
        if (strlen(trim($text)) < 50) {
            if (preg_match_all('/\(([\x20-\x7E\s]{4,})\)/', $content, $literalMatches)) {
                $text .= ' '.implode(' ', $literalMatches[1]);
            }
        }

        return $text;
    }

    /**
     * Decode octal and escaped characters in PDF string chunks.
     */
    protected function decodePdfString(string $string): string
    {
        $string = str_replace(['\\(', '\\)', '\\\\'], ['(', ')', '\\'], $string);

        // Replace octal escapes like \101
        return preg_replace_callback('/\\\([0-7]{1,3})/', function ($matches) {
            return chr(octdec($matches[1]));
        }, $string);
    }

    /**
     * Extract metadata or basic context from an image.
     */
    protected function extractMetadataFromImage(string $filePath, string $filename): string
    {
        $info = ["Image file: {$filename}"];

        if (function_exists('exif_read_data')) {
            $exif = @exif_read_data($filePath);
            if (is_array($exif)) {
                if (! empty($exif['ImageDescription'])) {
                    $info[] = 'Description: '.$exif['ImageDescription'];
                }
                if (! empty($exif['Title'])) {
                    $info[] = 'Title: '.$exif['Title'];
                }
                if (! empty($exif['DateTimeOriginal'])) {
                    $info[] = 'Captured: '.$exif['DateTimeOriginal'];
                }
            }
        }

        return implode("\n", $info);
    }

    /**
     * Clean and normalize raw extracted text.
     */
    protected function cleanText(string $text): string
    {
        // Replace multiple whitespace/newlines
        $text = preg_replace('/[ \t]+/', ' ', $text);
        $text = preg_replace('/(\r?\n){3,}/', "\n\n", $text);

        return trim($text);
    }
}
