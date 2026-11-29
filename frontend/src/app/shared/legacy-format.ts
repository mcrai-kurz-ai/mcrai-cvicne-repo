// Pomocné formátovací funkce převzaté ze staré verze aplikace.

export function formatAmount(amount: any): string {
  const num = parseFloat(amount);
  if (isNaN(num)) {
    return '';
  }
  const parts = num.toFixed(2).split('.');
  parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
  return parts.join(',') + ' Kč';
}

export function formatDate(date: any): string {
  if (!date) {
    return '';
  }
  const d = new Date(date);
  return d.getDate() + '. ' + (d.getMonth() + 1) + '. ' + d.getFullYear();
}
