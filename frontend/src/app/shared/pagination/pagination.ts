import { Component, computed, input, output } from '@angular/core';

@Component({
  selector: 'app-pagination',
  templateUrl: './pagination.html',
})
export class Pagination {
  readonly page = input.required<number>();
  readonly pages = input.required<number>();
  readonly total = input<number | null>(null);

  readonly pageChange = output<number>();

  /** Čísla stránek kolem aktuální stránky (nejvýš 7 tlačítek). */
  protected readonly visiblePages = computed(() => {
    const pages = this.pages();
    const page = this.page();
    const from = Math.max(1, Math.min(page - 3, pages - 6));
    const to = Math.min(pages, from + 6);
    const result: number[] = [];
    for (let p = from; p <= to; p++) {
      result.push(p);
    }
    return result;
  });

  protected goTo(page: number): void {
    if (page >= 1 && page <= this.pages() && page !== this.page()) {
      this.pageChange.emit(page);
    }
  }
}
