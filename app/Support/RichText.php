<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * HTML uit de Quill-editor (nagebouwd naar de inlog-omgeving): opschonen bij opslaan,
 * veilig tonen en omzetten naar platte tekst. Alleen de opmaak uit de editor-toolbar
 * blijft over: kopjes (h2/h3), vet, cursief, onderstreept, lijsten en links.
 */
class RichText
{
    private static ?HtmlSanitizer $sanitizer = null;

    public static function looksLikeHtml(?string $value): bool
    {
        return preg_match('/<\/?[a-z][\s\S]*>/i', (string) $value) === 1;
    }

    /**
     * Schoont editor-HTML op. Platte tekst (bijv. van oudere invoer) blijft ongewijzigd.
     */
    public static function sanitize(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (! self::looksLikeHtml($value)) {
            return trim($value) === '' ? null : $value;
        }

        $html = self::sanitizer()->sanitize(self::normalizeQuillLists($value));

        return self::toPlainText($html) === '' ? null : $html;
    }

    /**
     * Voor weergave: HTML wordt (opnieuw) opgeschoond, platte tekst krijgt alinea's en regeleinden.
     */
    public static function render(?string $value): HtmlString
    {
        if (blank($value)) {
            return new HtmlString('');
        }

        if (self::looksLikeHtml($value)) {
            return new HtmlString((string) self::sanitize($value));
        }

        $paragraphs = preg_split("/\R{2,}/", trim($value)) ?: [];

        return new HtmlString(collect($paragraphs)
            ->map(fn (string $paragraph) => '<p>'.nl2br(e(trim($paragraph))).'</p>')
            ->implode(''));
    }

    public static function toPlainText(?string $value): string
    {
        $text = preg_replace('/<\/(p|h[1-6]|li)>|<br\s*\/?>/i', ' ', (string) $value) ?? (string) $value;

        return Str::squish(html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    private static function sanitizer(): HtmlSanitizer
    {
        return self::$sanitizer ??= new HtmlSanitizer(
            (new HtmlSanitizerConfig())
                ->allowElement('p')
                ->allowElement('br')
                ->allowElement('h2')
                ->allowElement('h3')
                ->allowElement('strong')
                ->allowElement('b')
                ->allowElement('em')
                ->allowElement('i')
                ->allowElement('u')
                ->allowElement('ul')
                ->allowElement('ol')
                ->allowElement('li')
                ->allowElement('a', ['href', 'target', 'rel'])
                // Quill-hulpelementen (bijv. <span class="ql-ui">) verdwijnen, hun tekst blijft.
                ->blockElement('span')
                ->blockElement('div')
                ->allowLinkSchemes(['http', 'https', 'mailto'])
                ->forceAttribute('a', 'rel', 'noopener noreferrer nofollow')
                ->forceAttribute('a', 'target', '_blank')
                ->withMaxInputLength(100_000)
        );
    }

    /**
     * Quill 2 zet alle lijsten in een <ol> met <li data-list="bullet|ordered">. Zet ze om naar
     * gewone <ul>/<ol>, zodat de opgeslagen HTML overal (ook buiten de editor) goed toont.
     */
    private static function normalizeQuillLists(string $html): string
    {
        if (! str_contains($html, 'data-list=')) {
            return $html;
        }

        $dom = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8"><div id="rt-root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        foreach (iterator_to_array((new DOMXPath($dom))->query('//ol[li[@data-list]]')) as $list) {
            /** @var DOMElement $list */
            $current = null;
            $currentType = null;

            foreach (iterator_to_array($list->childNodes) as $item) {
                if (! $item instanceof DOMElement || $item->tagName !== 'li') {
                    continue;
                }

                $type = $item->getAttribute('data-list') === 'bullet' ? 'ul' : 'ol';
                if ($current === null || $type !== $currentType) {
                    $current = $dom->createElement($type);
                    $currentType = $type;
                    $list->parentNode->insertBefore($current, $list);
                }

                $item->removeAttribute('data-list');
                $current->appendChild($item);
            }

            $list->parentNode->removeChild($list);
        }

        $root = $dom->getElementById('rt-root');
        $result = '';
        foreach ($root->childNodes as $child) {
            $result .= $dom->saveHTML($child);
        }

        return $result;
    }
}
