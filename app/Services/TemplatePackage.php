<?php

namespace App\Services;

use App\Models\CustomerPage;
use App\Models\PageTemplate;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use ZipArchive;

class TemplatePackage
{
    public const TYPES = [
        'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif',
        'webp' => 'image/webp', 'avif' => 'image/avif', 'svg' => 'image/svg+xml',
        'woff' => 'font/woff', 'woff2' => 'font/woff2', 'ttf' => 'font/ttf', 'otf' => 'font/otf',
    ];

    private array $files = [];

    private array $assets = [];

    private string $root = '';

    private int $cssBytes = 0;

    private function invalid(string $message): never
    {
        throw ValidationException::withMessages(['archive' => $message]);
    }

    public function import(UploadedFile $upload, string $key): void
    {
        if (! class_exists(ZipArchive::class)) {
            $this->invalid('The server needs the PHP ZIP extension to import a template.');
        }
        $zip = new ZipArchive;
        if ($zip->open($upload->getRealPath(), ZipArchive::RDONLY) !== true) {
            $this->invalid('Choose a valid ZIP archive.');
        }
        try {
            if ($zip->numFiles > 300) {
                $this->invalid('Include at most 300 files and folders.');
            }
            $size = 0;
            $entries = [];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $info = $zip->statIndex($i);
                $name = $info['name'];
                if (preg_match('~(^/|(^|/)\.\.(/|$)|[[:cntrl:]:\\\\])~', $name) || ! mb_check_encoding($name, 'UTF-8')) {
                    $this->invalid('The archive contains an unsafe path.');
                }
                $zip->getExternalAttributesIndex($i, $os, $attributes);
                if (($attributes >> 16 & 0170000) === 0120000) {
                    $this->invalid('Remove symbolic links from the ZIP.');
                }
                if (str_ends_with($name, '/') || str_starts_with($name, '__MACOSX/') || str_starts_with(basename($name), '.')) {
                    continue;
                }
                $size += $info['size'];
                if ($size > 16_000_000 || $info['size'] > 5_000_000) {
                    $this->invalid('The ZIP may expand to 16 MB with a maximum of 5 MB per file.');
                }
                $path = preg_replace('~^(\./)+~', '', $name);
                $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
                if (! isset(self::TYPES[$ext]) && ! in_array($ext, ['html', 'css'], true)) {
                    continue;
                }
                if (isset($this->files[$path])) {
                    $this->invalid('Remove duplicate file names.');
                }
                $this->files[$path] = $i;
                if (strtolower(basename($path)) === 'index.html') {
                    $entries[] = $path;
                }
            }
            $entry = in_array('index.html', $entries, true) ? 'index.html' : (count($entries) === 1 ? $entries[0] : null);
            if (! $entry) {
                $this->invalid('Include an index.html at the root or inside one project folder.');
            }
            $this->root = dirname($entry) === '.' ? '' : dirname($entry).'/';
            foreach ($this->files as $path => $index) {
                $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
                if (! isset(self::TYPES[$ext])) {
                    continue;
                }
                $file = $index.'.'.$ext;
                $this->assets[$path] = $file;
                $this->write($key, $file, $this->read($zip, $index, 5_000_000));
            }
            $html = $this->read($zip, $this->files[$entry], 512000);
            if (! mb_check_encoding($html, 'UTF-8')) {
                $this->invalid('Save index.html in UTF-8.');
            }
            $this->write($key, 'page.html', $this->clean($zip, $entry, $html));
        } finally {
            $zip->close();
        }
    }

    private function read(ZipArchive $zip, int $index, int $max): string
    {
        $content = $zip->getFromIndex($index, $max + 1);
        if ($content === false || strlen($content) > $max || strlen($content) !== $zip->statIndex($index)['size']) {
            $this->invalid('An archive entry is too large, encrypted or unreadable.');
        }

        return $content;
    }

    private function write(string $key, string $name, string $bytes): void
    {
        abort_unless(Storage::disk('local')->put("templates/$key/$name", $bytes), 500);
    }

    private function path(string $from, string $value): string
    {
        $value = rawurldecode(preg_split('/[?#]/', trim($value))[0]);
        $base = str_starts_with($value, '/') ? $this->root : dirname($from).'/';
        $parts = [];
        foreach (explode('/', $base.$value) as $part) {
            if ($part === '' || $part === '.') {
                continue;
            }
            if ($part === '..') {
                if (! $parts) {
                    return '';
                }
                array_pop($parts);
            } else {
                $parts[] = $part;
            }
        }

        return implode('/', $parts);
    }

    private function asset(string $from, string $value): string
    {
        $file = $this->assets[$this->path($from, $value)] ?? null;

        return $file ? '{{assets}}'.$file : '';
    }

    private function css(string $from, string $css): string
    {
        $this->cssBytes += strlen($css);
        if ($this->cssBytes > 1_000_000 || ! mb_check_encoding($css, 'UTF-8')) {
            $this->invalid('Use UTF-8 CSS up to 1 MB in total.');
        }
        $css = preg_replace('~@import\s+[^;]+;~i', '', $css);
        $css = preg_replace_callback('~url\(\s*["\x27]?([^"\x27)]+)["\x27]?\s*\)~i',
            fn ($m) => 'url("'.$this->asset($from, $m[1]).'")', $css);

        return str_replace('<', '\\3c ', $css);
    }

    private function document(string $html): DOMDocument
    {
        $doc = new DOMDocument;
        $doc->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);

        return $doc;
    }

    private function clean(ZipArchive $zip, string $entry, string $html): string
    {
        $doc = $this->document($html);
        $xpath = new DOMXPath($doc);
        $styles = '';
        foreach ($xpath->query('//style|//link') as $node) {
            if ($node->nodeName === 'style') {
                $styles .= $this->css($entry, $node->textContent)."\n";
            } elseif (strtolower($node->getAttribute('rel')) === 'stylesheet') {
                $file = $this->path($entry, $node->getAttribute('href'));
                if (isset($this->files[$file]) && str_ends_with(strtolower($file), '.css')) {
                    $styles .= $this->css($file, $this->read($zip, $this->files[$file], 1_000_000))."\n";
                }
            }
        }
        $body = $doc->getElementsByTagName('body')->item(0);
        if (! $body) {
            $this->invalid('Include a body in index.html.');
        }
        $allowed = explode(' ', 'body div span main aside section header footer nav article h1 h2 h3 h4 h5 h6 p br hr img a b i u em strong s small mark sup sub ul ol li dl dt dd figure figcaption blockquote pre code table thead tbody tr th td time address details summary picture button');
        foreach ($xpath->query('//body/descendant-or-self::*') as $node) {
            if (! in_array($node->nodeName, $allowed, true)) {
                $node->parentNode?->removeChild($node);

                continue;
            }
            foreach (iterator_to_array($node->attributes) as $attr) {
                $name = $attr->nodeName;
                $value = $attr->value;
                if ($name === 'style') {
                    $node->setAttribute('style', $this->css($entry, $value));
                } elseif ($node->nodeName === 'img' && $name === 'src') {
                    $src = $value === '{{item.image}}' ? $value : $this->asset($entry, $value);
                    if ($src) {
                        $node->setAttribute('src', $src);
                    } else {
                        $node->removeAttribute('src');
                    }
                } elseif ($node->nodeName === 'a' && $name === 'href' && preg_match('~^(#[\w-]+|\{\{(?:website|item\.url)\}\})$~D', $value)) {
                    continue;
                } elseif (! in_array($name, ['id', 'class', 'title', 'alt', 'lang', 'dir', 'role', 'aria-label', 'width', 'height', 'loading', 'data-sb-repeat'], true)) {
                    $node->removeAttribute($name);
                }
            }
        }
        if (! trim($body->textContent) && ! $body->getElementsByTagName('img')->length) {
            $this->invalid('No static content found. Upload a built HTML/CSS page.');
        }
        $repeat = $xpath->query('//*[@data-sb-repeat]');
        if ($repeat->length > 1 || ($repeat->length && ($repeat[0]->nodeName === 'body' || $repeat[0]->getAttribute('data-sb-repeat') !== 'items'))) {
            $this->invalid('Use one data-sb-repeat="items" element inside the body.');
        }

        return '<!doctype html><html><head><style>'.$styles.'</style></head>'.$doc->saveHTML($body).'</html>';
    }

    public function render(PageTemplate $design, CustomerPage $page): string
    {
        $base = url('/template-assets/'.$design->package_id).'/';
        $html = Storage::disk('local')->get("templates/$design->package_id/page.html");
        abort_unless($html, 404);
        $doc = $this->document(str_replace('{{assets}}', e($base), $html));
        $xpath = new DOMXPath($doc);
        $fields = ['{{name}}' => $page->display_name, '{{headline}}' => $page->headline ?? '',
            '{{bio}}' => $page->bio ?? '', '{{location}}' => $page->location ?? '', '{{website}}' => $page->website ?? ''];
        $repeat = $xpath->query('//*[@data-sb-repeat]')->item(0);
        if ($repeat) {
            $anchor = $doc->createComment('items');
            $repeat->parentNode->replaceChild($anchor, $repeat);
        }
        $this->populate($xpath, $doc->getElementsByTagName('body')[0], $fields);
        if ($repeat) {
            $repeat->removeAttribute('data-sb-repeat');
            foreach ($page->items as $item) {
                $clone = $repeat->cloneNode(true);
                $anchor->parentNode->insertBefore($clone, $anchor);
                $this->populate($xpath, $clone, $fields + [
                    '{{item.title}}' => $item->title, '{{item.description}}' => $item->description ?? '',
                    '{{item.price}}' => $item->price === null ? '' : $item->formattedPrice(),
                    '{{item.image}}' => $item->image ? route(request()->routeIs('api.v1.*') ? 'api.v1.page.items.photo' : 'items.photo', $item) : '',
                    '{{item.url}}' => $item->url ?? '',
                ]);
            }
            $anchor->parentNode->removeChild($anchor);
        }
        $policy = "default-src 'none'; script-src 'none'; style-src 'unsafe-inline'; img-src ".$base.' '.url('/media')."/; font-src $base; base-uri 'none'; form-action 'none';";

        return '<!doctype html><html><head><meta charset="utf-8"><meta http-equiv="Content-Security-Policy" content="'.e($policy).'"><meta name="viewport" content="width=device-width, initial-scale=1">'
            .$doc->saveHTML($doc->getElementsByTagName('style')[0]).'</head>'.$doc->saveHTML($doc->getElementsByTagName('body')[0]).'</html>';
    }

    private function populate(DOMXPath $xpath, DOMElement $node, array $fields): void
    {
        foreach ($xpath->query('.//text()', $node) as $text) {
            $text->nodeValue = strtr($text->nodeValue, $fields);
        }
        foreach ($xpath->query('descendant-or-self::*[@src or @href or @alt]', $node) as $element) {
            if ($element->hasAttribute('alt')) {
                $element->setAttribute('alt', strtr($element->getAttribute('alt'), $fields));
            }
            if ($element->getAttribute('src') === '{{item.image}}') {
                if (! empty($fields['{{item.image}}'])) {
                    $element->setAttribute('src', $fields['{{item.image}}']);
                } else {
                    $element->parentNode?->removeChild($element);
                }
            }
            $href = $element->getAttribute('href');
            if (isset($fields[$href])) {
                if (preg_match('~^https?://~i', $fields[$href])) {
                    $element->setAttribute('href', $fields[$href]);
                    $element->setAttribute('target', '_blank');
                    $element->setAttribute('rel', 'noopener noreferrer');
                } else {
                    $element->removeAttribute('href');
                }
            }
        }
    }
}
