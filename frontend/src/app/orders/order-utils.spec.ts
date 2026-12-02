import { formatPrice, isOverdue, todayIso } from './order-utils';

describe('order-utils', () => {
  describe('isOverdue', () => {
    const now = new Date(2026, 11, 10, 10, 0);

    it('returns true for an open order with a past due date', () => {
      expect(isOverdue({ status: 'in_progress', dueDate: '2026-12-01' }, now)).toBe(true);
    });

    it('returns false when the due date is today', () => {
      expect(isOverdue({ status: 'in_progress', dueDate: '2026-12-10' }, now)).toBe(false);
      expect(
        isOverdue({ status: 'in_progress', dueDate: '2026-12-10' }, new Date(2026, 11, 10, 23, 59)),
      ).toBe(false);
    });

    it('returns true from the day after the due date', () => {
      expect(
        isOverdue({ status: 'in_progress', dueDate: '2026-12-09' }, new Date(2026, 11, 10, 0, 1)),
      ).toBe(true);
    });

    it('returns false for a future due date', () => {
      expect(isOverdue({ status: 'new', dueDate: '2026-12-24' }, now)).toBe(false);
    });

    it('returns false for closed orders', () => {
      expect(isOverdue({ status: 'done', dueDate: '2026-12-01' }, now)).toBe(false);
      expect(isOverdue({ status: 'cancelled', dueDate: '2026-12-01' }, now)).toBe(false);
    });

    it('returns false when there is no due date', () => {
      expect(isOverdue({ status: 'new', dueDate: null }, now)).toBe(false);
    });
  });

  it('formats price in CZK', () => {
    expect(formatPrice(12500).replace(/\s/g, ' ')).toBe('12 500 Kč');
    expect(formatPrice(99.5).replace(/\s/g, ' ')).toBe('99,5 Kč');
  });

  it('formats today as ISO date', () => {
    expect(todayIso(new Date(2027, 0, 5))).toBe('2027-01-05');
  });
});
