function escapeHtml(raw: string): string {
    return raw
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function formatInline(escapedLine: string): string {
    return escapedLine
        .replace(
            /`([^`]+)`/g,
            '<code class="px-1 py-0.5 rounded-sm bg-surface-container-high font-mono text-[11px]">$1</code>'
        )
        .replace(/\*\*([^*]+)\*\*/g, '<strong class="font-semibold text-on-surface">$1</strong>')
        .replace(/~~([^~]+)~~/g, '<del class="line-through opacity-75">$1</del>')
        .replace(/\*([^*]+)\*/g, '<em class="italic">$1</em>');
}

/**
 * Render safe basic Markdown only (bold, italic, strikethrough, inline code, bullet lists).
 * Escapes all HTML first to prevent XSS.
 */
export function renderSafeMarkdown(input: string): string {
    if (!input) {
        return '';
    }

    const lines = escapeHtml(input).split(/\r?\n/);
    const htmlParts: string[] = [];
    let inList = false;

    for (const line of lines) {
        const listMatch = line.match(/^\s*[-*]\s+(.+)$/);

        if (listMatch) {
            if (!inList) {
                htmlParts.push('<ul class="list-disc pl-4 space-y-0.5 my-1">');
                inList = true;
            }
            htmlParts.push(`<li>${formatInline(listMatch[1])}</li>`);
            continue;
        }

        if (inList) {
            htmlParts.push('</ul>');
            inList = false;
        }

        if (line.trim() === '') {
            htmlParts.push('<div class="h-1.5"></div>');
            continue;
        }

        htmlParts.push(`<p>${formatInline(line)}</p>`);
    }

    if (inList) {
        htmlParts.push('</ul>');
    }

    return htmlParts.join('');
}
