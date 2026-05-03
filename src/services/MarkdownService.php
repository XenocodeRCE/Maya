<?php

declare(strict_types=1);

namespace Maya\Services;

/**
 * MarkdownService — Very lightweight Markdown → HTML converter.
 *
 * Supports:
 *   - # H1 / ## H2 / ... / ###### H6
 *   - **bold** / *italic*
 *   - - unordered list items
 *   - - [ ] / - [x] task list items
 *   - 1. ordered list items
 *   - `inline code`
 *   - > / >> / >>> nested blockquotes
 *   - --- horizontal rule
 *   - Blank lines → paragraph breaks
 */
class MarkdownService
{
    public static function toHtml(string $markdown): string
    {
        $lines  = explode("\n", str_replace("\r\n", "\n", $markdown));
        $html   = '';
        $buffer = [];  // paragraph buffer
        $listType = null;
        $listItemBuffer = [];
        $blockquoteBuffer = [];
        $pendingListBreak = false;

        $flushParagraph = function () use (&$buffer, &$html) {
            if (!empty($buffer)) {
                $text = implode(' ', $buffer);
                $html .= '<p>' . self::inlineFormat($text) . "</p>\n";
                $buffer = [];
            }
        };

        $flushBlockquote = function () use (&$blockquoteBuffer, &$html) {
            if (!empty($blockquoteBuffer)) {
                $html .= self::renderBlockquote($blockquoteBuffer);
                $blockquoteBuffer = [];
            }
        };

        $flushListItem = function () use (&$listItemBuffer, &$html) {
            if (!empty($listItemBuffer)) {
                $html .= self::renderListItem($listItemBuffer) . "\n";
                $listItemBuffer = [];
            }
        };

        $closeList = function () use (&$listType, &$html, $flushListItem) {
            if ($listType === null) {
                return;
            }

            $flushListItem();
            $html .= $listType === 'ul' ? "</ul>\n" : "</ol>\n";
            $listType = null;
        };

        foreach ($lines as $line) {
            $trimmed = rtrim($line);

            if ($listType !== null) {
                $nextListItem = $listType === 'ul'
                    ? self::matchUnorderedListItem(trim($trimmed))
                    : self::matchOrderedListItem(trim($trimmed));

                if ($trimmed === '') {
                    $pendingListBreak = true;
                    continue;
                }

                if ($nextListItem !== null) {
                    $flushListItem();
                    $listItemBuffer[] = $nextListItem;
                    $pendingListBreak = false;
                    continue;
                }

                if (preg_match('/^\s+(.+)$/', $line, $m)) {
                    if ($pendingListBreak) {
                        $listItemBuffer[] = '';
                    }
                    $listItemBuffer[] = $m[1];
                    $pendingListBreak = false;
                    continue;
                }

                $closeList();
                $pendingListBreak = false;
            }

            if (!empty($blockquoteBuffer) && !self::isBlockquoteLine($line)) {
                $flushBlockquote();
            }

            // Horizontal rule
            if (preg_match('/^-{3,}$/', $trimmed)) {
                $flushParagraph();
                $closeList();
                $flushBlockquote();
                $html .= "<hr>\n";
                continue;
            }

            // Headings
            if (preg_match('/^(#{1,6})\s+(.+)$/', $trimmed, $m)) {
                $flushParagraph();
                $closeList();
                $flushBlockquote();
                $level = strlen($m[1]);
                $html .= "<h{$level}>" . self::inlineFormat($m[2]) . "</h{$level}>\n";
                continue;
            }

            // Blockquote
            if (self::isBlockquoteLine($line)) {
                $flushParagraph();
                $closeList();
                $blockquoteBuffer[] = $line;
                continue;
            }

            // Unordered list item
            $unorderedItem = self::matchUnorderedListItem(trim($trimmed));
            if ($unorderedItem !== null) {
                $flushParagraph();
                $flushBlockquote();
                if ($listType === 'ol') {
                    $closeList();
                }
                if ($listType !== 'ul') {
                    $html .= "<ul>\n";
                    $listType = 'ul';
                }
                $listItemBuffer[] = $unorderedItem;
                continue;
            }

            // Ordered list item
            $orderedItem = self::matchOrderedListItem(trim($trimmed));
            if ($orderedItem !== null) {
                $flushParagraph();
                $flushBlockquote();
                if ($listType === 'ul') {
                    $closeList();
                }
                if ($listType !== 'ol') {
                    $html .= "<ol>\n";
                    $listType = 'ol';
                }
                $listItemBuffer[] = $orderedItem;
                continue;
            }

            // Blank line → flush paragraph + close lists
            if ($trimmed === '') {
                $flushParagraph();
                $closeList();
                $flushBlockquote();
                continue;
            }

            // Regular text → accumulate into paragraph
            $closeList();
            $buffer[] = $trimmed;
        }

        $flushParagraph();
        $closeList();
        $flushBlockquote();

        return $html;
    }

    private static function matchUnorderedListItem(string $text): ?string
    {
        if (preg_match('/^[-*+]\s+(.+)$/', $text, $matches)) {
            return $matches[1];
        }

        return null;
    }

    private static function matchOrderedListItem(string $text): ?string
    {
        if (preg_match('/^\d+\.\s+(.+)$/', $text, $matches)) {
            return $matches[1];
        }

        return null;
    }

    private static function renderBufferedText(array $lines): string
    {
        $chunks = [];
        $current = [];

        foreach ($lines as $line) {
            $trimmed = trim($line);

            if ($trimmed === '') {
                if (!empty($current)) {
                    $chunks[] = implode(' ', $current);
                    $current = [];
                }
                continue;
            }

            $current[] = $trimmed;
        }

        if (!empty($current)) {
            $chunks[] = implode(' ', $current);
        }

        return implode('<br><br>', array_map(self::inlineFormat(...), $chunks));
    }

    private static function renderListItem(array $lines): string
    {
        $firstLine = trim((string) array_shift($lines));

        if (preg_match('/^\[( |x|X)\]\s+(.+)$/', $firstLine, $matches)) {
            $checked = strtoupper($matches[1]) === 'X';
            $contentLines = array_merge([$matches[2]], $lines);

            return sprintf(
                '<li class="task-list-item"><span class="task-checkbox%s" aria-hidden="true"></span><span class="task-list-text">%s</span></li>',
                $checked ? ' is-checked' : '',
                self::renderBufferedText($contentLines)
            );
        }

        return '<li>' . self::renderBufferedText(array_merge([$firstLine], $lines)) . '</li>';
    }

    private static function renderBlockquote(array $lines): string
    {
        $innerLines = [];

        foreach ($lines as $line) {
            $innerLines[] = preg_replace('/^\s*>\s?/', '', rtrim($line), 1) ?? '';
        }

        return '<blockquote>' . self::toHtml(implode("\n", $innerLines)) . "</blockquote>\n";
    }

    private static function isBlockquoteLine(string $line): bool
    {
        return preg_match('/^\s*>+\s?.*$/', rtrim($line)) === 1;
    }

    private static function inlineFormat(string $text): string
    {
        // Escape HTML first
        $text = htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        // Inline code
        $text = preg_replace('/`([^`]+)`/', '<code>$1</code>', $text);

        // Bold
        $text = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $text);

        // Italic
        $text = preg_replace('/\*(.+?)\*/', '<em>$1</em>', $text);

        // Links [text](url)
        $text = preg_replace('/\[([^\]]+)\]\(([^)]+)\)/', '<a href="$2">$1</a>', $text);

        return $text;
    }
}
