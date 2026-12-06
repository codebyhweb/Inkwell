/** Number formatting helpers matching the approved UI (e.g. 210000 → "210K"). */

export function formatCount(n: number): string {
  if (n >= 1_000_000) {
    return trimZero((n / 1_000_000).toFixed(1)) + 'M';
  }
  if (n >= 1_000) {
    return trimZero((n / 1_000).toFixed(1)) + 'K';
  }
  return String(n);
}

function trimZero(s: string): string {
  return s.replace(/\.0$/, '');
}

export function formatNumber(n: number): string {
  return n.toLocaleString('en-US');
}
