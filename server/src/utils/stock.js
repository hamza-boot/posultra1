export function stockStatus(quantity, safetyThreshold) {
  const q = Number(quantity);
  const s = Number(safetyThreshold);
  if (q <= 0) return 'نفد';
  if (q <= s) return 'على وشك النفاد';
  return 'متوفر';
}

export function roundMoney(n) {
  return Math.round(Number(n) * 100) / 100;
}

export function genInvoiceNumber(prefix = 'INV') {
  const d = new Date();
  const date = d.toISOString().slice(0, 10).replace(/-/g, '');
  const rand = Math.random().toString(36).slice(2, 6).toUpperCase();
  return `${prefix}-${date}-${rand}`;
}
