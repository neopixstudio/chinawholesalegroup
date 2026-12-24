/** Public URL for an image field value: a path on the public disk, or an absolute URL. */
export function mediaUrl(value) {
  if (!value) return null;
  return /^(https?:)?\/\//.test(value) || value.startsWith('/') || value.startsWith('blob:') ? value : `/storage/${value}`;
}

export function formatBytes(bytes) {
  if (!bytes) return '—';
  const units = ['B', 'KB', 'MB', 'GB'];
  const i = Math.min(Math.floor(Math.log(bytes) / Math.log(1024)), units.length - 1);
  return `${(bytes / 1024 ** i).toFixed(i ? 1 : 0)} ${units[i]}`;
}
