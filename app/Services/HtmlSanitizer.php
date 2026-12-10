<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;

/**
 * Remove conteúdo executável de HTML rico por lista estrita de permissão.
 *
 * A sanitização ocorre no servidor, sem depender do editor do navegador. As
 * tags permitidas preservam formatação textual básica (negrito, itálico,
 * listas, links) e qualquer elemento fora da lista é desfeito, mantendo o
 * texto. Elementos intrinsecamente executáveis são removidos por completo.
 */
class HtmlSanitizer
{
    private const ALLOWED_TAGS = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'strike', 'del',
        'ins', 'mark', 'small', 'sub', 'sup', 'blockquote', 'code', 'pre',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'ul', 'ol', 'li', 'a', 'span',
        'div', 'hr',
    ];

    private const DROPPED_TAGS = [
        'script', 'style', 'iframe', 'object', 'embed', 'applet', 'form',
        'input', 'button', 'textarea', 'select', 'option', 'link', 'meta',
        'base', 'svg', 'math', 'template', 'noscript', 'frame', 'frameset',
    ];

    private const ALLOWED_ATTRIBUTES = [
        'a' => ['href', 'title', 'target', 'rel'],
    ];

    private const ALLOWED_SCHEMES = ['http', 'https', 'mailto', 'tel'];

    private const EXECUTABLE_SCHEMES = [
        'javascript', 'vbscript', 'data', 'file', 'blob', 'about',
    ];

    public static function sanitize(?string $html): string
    {
        return (new self())->clean((string) $html);
    }

    public function clean(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }

        $document = new DOMDocument('1.0', 'UTF-8');

        $previous = libxml_use_internal_errors(true);
        $document->loadHTML(
            '<?xml encoding="UTF-8"><div id="__sanitizer_root">' . $html . '</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $xpath = new DOMXPath($document);
        $root = $xpath->query('//*[@id="__sanitizer_root"]')->item(0);

        if (!$root instanceof DOMElement) {
            return '';
        }

        $this->removeComments($document);

        $elements = [];
        foreach ($document->getElementsByTagName('*') as $element) {
            $elements[] = $element;
        }

        foreach ($elements as $element) {
            if ($element === $root || !$element->parentNode instanceof DOMNode) {
                continue;
            }

            $this->sanitizeElement($element);
        }

        $output = '';
        foreach (iterator_to_array($root->childNodes) as $child) {
            $output .= $document->saveHTML($child);
        }

        return $output;
    }

    private function sanitizeElement(DOMElement $element): void
    {
        $tag = strtolower($element->nodeName);

        if (in_array($tag, self::DROPPED_TAGS, true)) {
            $element->parentNode->removeChild($element);

            return;
        }

        if (!in_array($tag, self::ALLOWED_TAGS, true)) {
            $this->unwrap($element);

            return;
        }

        $this->sanitizeAttributes($element, $tag);
    }

    private function sanitizeAttributes(DOMElement $element, string $tag): void
    {
        $allowed = self::ALLOWED_ATTRIBUTES[$tag] ?? [];

        for ($i = $element->attributes->length - 1; $i >= 0; $i--) {
            $attribute = $element->attributes->item($i);

            if ($attribute === null) {
                continue;
            }

            $name = strtolower($attribute->nodeName);

            if (!in_array($name, $allowed, true)) {
                $element->removeAttribute($attribute->nodeName);

                continue;
            }

            if ($name === 'href' && !$this->isSafeUrl($attribute->nodeValue)) {
                $element->removeAttribute($attribute->nodeName);
            }
        }

        if ($tag === 'a') {
            $target = strtolower(trim((string) $element->getAttribute('target')));
            if ($target === '_blank') {
                $element->setAttribute('rel', 'noopener noreferrer');
            }
        }
    }

    private function isSafeUrl(?string $url): bool
    {
        $url = trim((string) $url);

        if ($url === '') {
            return true;
        }

        $normalized = strtolower(preg_replace('/[\x00-\x20]+/', '', $url));

        if (preg_match('/^([a-z][a-z0-9+.\-]*):/i', $normalized, $matches)) {
            $scheme = $matches[1];

            if (in_array($scheme, self::EXECUTABLE_SCHEMES, true)) {
                return false;
            }

            return in_array($scheme, self::ALLOWED_SCHEMES, true);
        }

        return true;
    }

    private function unwrap(DOMElement $element): void
    {
        $parent = $element->parentNode;

        if ($parent === null) {
            return;
        }

        while ($element->firstChild !== null) {
            $parent->insertBefore($element->firstChild, $element);
        }

        $parent->removeChild($element);
    }

    private function removeComments(DOMDocument $document): void
    {
        $xpath = new DOMXPath($document);

        foreach ($xpath->query('//comment()') as $comment) {
            if ($comment->parentNode !== null) {
                $comment->parentNode->removeChild($comment);
            }
        }
    }
}
