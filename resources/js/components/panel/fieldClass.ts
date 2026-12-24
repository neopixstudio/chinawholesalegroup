/** Tailwind classes shared by panel inputs, with a red border when the field has an error. */
export const fieldClass = (error?: string) =>
    'w-full px-3 py-2.5 rounded-lg border text-sm focus:outline-none focus:border-teal-600 focus:ring-1 focus:ring-teal-600 transition ' +
    (error ? 'border-red-400' : 'border-gray-200');
