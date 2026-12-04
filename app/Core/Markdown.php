<?php

namespace App\Core;

/**
 * Small, safe Markdown → HTML renderer for health articles.
 *
 *   Markdown::toHtml("## Heading\n\nSome **bold** text and a [link](https://example.com).")
 *
 * Supports: ATX headings (#–######), paragraphs, **bold** / __bold__, *italic* / _italic_, `inline code`,
 * fenced code blocks (```), [links](url), unordered (-, *, +) and ordered (1.) lists, > blockquotes,
 * horizontal rules (---, ***, ___), hard line breaks (two trailing spaces) and backslash escapes.
 *
 * Security: raw HTML is always escaped, never output. Link targets are allowed only for http:, https:,
 * mailto: and site-relative paths ("/page"); any other link (javascript:, data:, vbscript:, …) is
 * rendered as its plain text without the URL.
 */
class Markdown
{
    /** @var list<string> placeholder contents for the current inline pass */
    private array $stash = [];

    public static function toHtml(string $markdown): string
    {
        // NUL bytes are used internally as placeholder markers.
        $markdown = str_replace(["\r\n", "\r", "\0"], ["\n", "\n", ''], $markdown);

        return (new self())->blocks(explode("\n", $markdown));
    }

    /** Is this link target allowed in an href? */
    public static function isSafeUrl(string $url): bool
    {
        $url = trim($url);
        if ($url === '' || preg_match('/[\x00-\x20\x7f]/', $url)) {
            return false;
        }

        return (bool) preg_match('#^(https?://[^/\s]|mailto:[^\s]|/(?![/\\\\]))#i', $url);
    }

    // ---------------------------------------------------------------- blocks

    /** @param list<string> $lines */
    private function blocks(array $lines): string
    {
        $out = [];
        $paragraph = [];
        $count = count($lines);
        $flush = function () use (&$paragraph, &$out) {
            if ($paragraph !== []) {
                $out[] = '<p>'.$this->inline(implode("\n", $paragraph)).'</p>';
                $paragraph = [];
            }
        };

        for ($i = 0; $i < $count; $i++) {
            $line = $lines[$i];

            if (trim($line) === '') {
                $flush();

                continue;
            }

            // Fenced code block.
            if (preg_match('/^ {0,3}(```|~~~)/', $line, $m)) {
                $flush();
                $fence = $m[1];
                $code = [];
                for ($i++; $i < $count && ! preg_match('/^ {0,3}'.preg_quote($fence, '/').'\s*$/', $lines[$i]); $i++) {
                    $code[] = $lines[$i];
                }
                $out[] = '<pre><code>'.e(implode("\n", $code).($code ? "\n" : '')).'</code></pre>';

                continue;
            }

            // Heading.
            if (preg_match('/^ {0,3}(#{1,6})(?:[ \t]+(.*?))?(?:[ \t]+#+)?[ \t]*$/', $line, $m)) {
                $flush();
                $level = strlen($m[1]);
                $out[] = "<h{$level}>".$this->inline(trim($m[2] ?? ''))."</h{$level}>";

                continue;
            }

            // Horizontal rule (checked before lists so "* * *" and "---" are rules).
            if (preg_match('/^ {0,3}([-*_])([ \t]*\1){2,}[ \t]*$/', $line)) {
                $flush();
                $out[] = '<hr>';

                continue;
            }

            // Blockquote: consecutive lines starting with ">" (plus lazy continuation lines).
            if (preg_match('/^ {0,3}>/', $line)) {
                $flush();
                $quoted = [];
                while ($i < $count && trim($lines[$i]) !== '') {
                    $quoted[] = preg_replace('/^ {0,3}> ?/', '', $lines[$i]);
                    $i++;
                }
                $i--;
                $out[] = "<blockquote>\n".$this->blocks($quoted)."\n</blockquote>";

                continue;
            }

            // Lists.
            if (preg_match('/^ {0,3}([-*+]|\d{1,9}[.)])[ \t]+/', $line, $m)) {
                $flush();
                $ordered = ! in_array($m[1], ['-', '*', '+'], true);
                $pattern = $ordered ? '/^ {0,3}(\d{1,9})[.)][ \t]+(.*)$/' : '/^ {0,3}[-*+][ \t]+(.*)$/';
                $items = [];
                $start = $ordered ? (int) $m[1] : 1;
                while ($i < $count) {
                    $current = $lines[$i];
                    if (preg_match($pattern, $current, $im)) {
                        $items[] = [$ordered ? $im[2] : $im[1]];
                    } elseif (trim($current) !== '' && $items !== [] && ! $this->startsBlock($current)) {
                        // Continuation of the previous item.
                        $items[array_key_last($items)][] = ltrim($current);
                    } else {
                        break;
                    }
                    $i++;
                }
                $i--;
                $tag = $ordered ? 'ol' : 'ul';
                $html = $ordered && $start !== 1 ? "<ol start=\"{$start}\">" : "<{$tag}>";
                foreach ($items as $item) {
                    $html .= "\n<li>".$this->inline(implode("\n", $item)).'</li>';
                }
                $out[] = $html."\n</{$tag}>";

                continue;
            }

            $paragraph[] = $line;
        }
        $flush();

        return implode("\n", $out);
    }

    /** Does this line start a different kind of block (ends a list item continuation)? */
    private function startsBlock(string $line): bool
    {
        return (bool) preg_match('/^ {0,3}(#{1,6}([ \t]|$)|>|```|~~~|([-*_])([ \t]*\3){2,}[ \t]*$|[-*+][ \t]|\d{1,9}[.)][ \t])/', $line);
    }

    // ---------------------------------------------------------------- inline

    private function inline(string $text): string
    {
        $this->stash = [];

        // Backslash escapes: the escaped character is taken literally.
        $text = (string) preg_replace_callback('/\\\\([\\\\`*_{}\[\]()#+\-.!>])/', fn ($m) => $this->hold(e($m[1])), $text);

        // Code spans: content is escaped and not processed further.
        $text = (string) preg_replace_callback('/(`+)(.+?)\1/s', fn ($m) => $this->hold('<code>'.e(trim($m[2])).'</code>'), $text);

        // Links: [text](url "optional title"). Unsafe targets keep only the text.
        $text = (string) preg_replace_callback(
            '/\[((?:[^\[\]]|\[[^\[\]]*\])*)\]\(\s*<?([^\s()<>]*(?:\([^\s()<>]*\)[^\s()<>]*)*)>?(?:\s+"([^"]*)")?\s*\)/',
            function ($m) {
                $label = $this->emphasis(e($m[1]));
                $url = html_entity_decode($m[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                if (! self::isSafeUrl($url)) {
                    return $this->hold($label);
                }
                $title = isset($m[3]) && $m[3] !== '' ? ' title="'.e($m[3]).'"' : '';
                $external = preg_match('#^https?://#i', $url) ? ' rel="noopener nofollow"' : '';

                return $this->hold('<a href="'.e($url).'"'.$title.$external.'>'.$label.'</a>');
            },
            $text
        );

        // Everything else is escaped, so raw HTML is shown as text.
        $html = $this->emphasis(e($text));

        // Hard line breaks (two or more trailing spaces, or a trailing backslash already consumed).
        $html = (string) preg_replace('/ {2,}\n/', "<br>\n", $html);

        return $this->restore($html);
    }

    /** **bold**, __bold__, *italic*, _italic_ on already-escaped text. */
    private function emphasis(string $html): string
    {
        $html = (string) preg_replace('/\*\*(?=\S)(.+?)(?<=\S)\*\*/s', '<strong>$1</strong>', $html);
        $html = (string) preg_replace('/(?<![A-Za-z0-9_])__(?=\S)(.+?)(?<=\S)__(?![A-Za-z0-9_])/s', '<strong>$1</strong>', $html);
        $html = (string) preg_replace('/\*(?=\S)(.+?)(?<=\S)\*/s', '<em>$1</em>', $html);

        return (string) preg_replace('/(?<![A-Za-z0-9_])_(?=\S)(.+?)(?<=\S)_(?![A-Za-z0-9_])/s', '<em>$1</em>', $html);
    }

    private function hold(string $html): string
    {
        $this->stash[] = $html;

        return "\0".(count($this->stash) - 1)."\0";
    }

    private function restore(string $html): string
    {
        // Placeholders may be nested (e.g. a code span inside link text), so repeat until none remain.
        for ($n = 0; $n < 5 && str_contains($html, "\0"); $n++) {
            $html = (string) preg_replace_callback('/\0(\d+)\0/', fn ($m) => $this->stash[(int) $m[1]] ?? '', $html);
        }

        return $html;
    }
}
