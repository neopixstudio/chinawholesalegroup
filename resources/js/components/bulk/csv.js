// Text starting with = + - @ would run as a formula in Excel or Sheets (same rule as App\Support\CsvExport).
const cell = (value) => {
    let text = value === null || value === undefined ? '' : String(value);
    if (/^[=+\-@\t\r]/.test(text) && Number.isNaN(Number(text))) text = `'${text}`;
    return /[",\r\n]/.test(text) ? `"${text.replace(/"/g, '""')}"` : text;
};

/** Downloads rows as CSV. Columns are { "Heading": row => value }. */
export function downloadCsv(name, columns, rows) {
    const lines = [Object.keys(columns), ...rows.map((row) => Object.values(columns).map((value) => value(row)))];
    // The byte order mark makes Excel show Bangla text and the ৳ sign correctly.
    const blob = new Blob(['\uFEFF' + lines.map((line) => line.map(cell).join(',')).join('\r\n')], { type: 'text/csv;charset=utf-8' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = `${name}-${new Date().toLocaleDateString('sv-SE')}.csv`;
    link.click();
    setTimeout(() => URL.revokeObjectURL(link.href), 1000);
}
