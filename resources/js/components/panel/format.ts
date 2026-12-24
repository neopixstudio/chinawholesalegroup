/** ৳1,234.50 — amounts in taka, as the rest of the shop shows them. */
export const money = (value: number | string | null | undefined) =>
    '৳' + Number(value ?? 0).toLocaleString('en-US', { minimumFractionDigits: 0, maximumFractionDigits: 2 });

export const date = (value: string | null | undefined) =>
    value ? new Date(value).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' }) : '—';

/** Badge colours for the statuses the panels show. */
export const badgeClass = (status: string | null | undefined) =>
    ({
        pending: 'bg-amber-50 text-amber-700 border-amber-200',
        processing: 'bg-sky-50 text-sky-700 border-sky-200',
        available: 'bg-teal-50 text-teal-700 border-teal-200',
        approved: 'bg-teal-50 text-teal-700 border-teal-200',
        completed: 'bg-teal-50 text-teal-700 border-teal-200',
        dispatched: 'bg-teal-50 text-teal-700 border-teal-200',
        accepted: 'bg-sky-50 text-sky-700 border-sky-200',
        packed: 'bg-indigo-50 text-indigo-700 border-indigo-200',
        new: 'bg-gray-50 text-gray-700 border-gray-200',
        cancelled: 'bg-red-50 text-red-700 border-red-200',
        rejected: 'bg-red-50 text-red-700 border-red-200',
    })[status ?? ''] ?? 'bg-gray-50 text-gray-700 border-gray-200';
