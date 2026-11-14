const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, char => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
})[char])

/**
 * Printable HTML document for a list page: a title, a subtitle and a plain table. Every value is escaped.
 *
 * @param {{title: string, subtitle?: string, headings: string[], rows: Array<Array<string|number|null>>, numericColumns?: number[]}} table
 */
export function printableTableHtml({title, subtitle = '', headings, rows, numericColumns = []}) {
    const cell = (value, index) => `<td${numericColumns.includes(index) ? ' class="num"' : ''}>${escapeHtml(value ?? '—')}</td>`

    return `<!doctype html><html lang="ru"><head><meta charset="utf-8"><title>${escapeHtml(title)}</title>
<style>
body { font: 12px/1.4 system-ui, sans-serif; color: #0f172a; margin: 24px; }
h1 { font-size: 18px; margin: 0 0 4px; } p { margin: 0 0 16px; color: #475569; }
table { width: 100%; border-collapse: collapse; } th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
th { background: #f1f5f9; } .num { text-align: right; white-space: nowrap; }
</style></head><body>
<h1>${escapeHtml(title)}</h1><p>${escapeHtml(subtitle)}</p>
<table><thead><tr>${headings.map(heading => `<th>${escapeHtml(heading)}</th>`).join('')}</tr></thead>
<tbody>${rows.map(row => `<tr>${row.map(cell).join('')}</tr>`).join('')}</tbody></table></body></html>`
}

/**
 * Opens the document in a new window and starts printing. Returns false when the browser blocked the window.
 */
export function printHtml(html) {
    const printWindow = window.open('', '_blank')
    if (!printWindow) {
        return false
    }

    printWindow.document.write(html)
    printWindow.document.close()
    printWindow.focus()
    printWindow.print()

    return true
}
