import { ComponentFixture, TestBed } from '@angular/core/testing';
import { Pagination } from './pagination';

describe('Pagination', () => {
  let fixture: ComponentFixture<Pagination>;

  async function render(page: number, pages: number, total: number | null = null) {
    fixture.componentRef.setInput('page', page);
    fixture.componentRef.setInput('pages', pages);
    fixture.componentRef.setInput('total', total);
    fixture.autoDetectChanges();
    await fixture.whenStable();
    return fixture.nativeElement as HTMLElement;
  }

  function pageButtons(el: HTMLElement): string[] {
    return Array.from(el.querySelectorAll('button'))
      .map((b) => b.textContent?.trim() ?? '')
      .filter((text) => /^\d+$/.test(text));
  }

  beforeEach(async () => {
    await TestBed.configureTestingModule({ imports: [Pagination] }).compileComponents();
    fixture = TestBed.createComponent(Pagination);
  });

  it('renders nothing when there are no pages', async () => {
    const el = await render(1, 0);
    expect(el.querySelector('nav')).toBeNull();
  });

  it('shows all pages when there are few of them', async () => {
    const el = await render(1, 3, 45);
    expect(pageButtons(el)).toEqual(['1', '2', '3']);
    expect(el.textContent).toContain('Strana 1 z 3');
    expect(el.textContent).toContain('celkem 45');
  });

  it('shows at most seven pages around the current one', async () => {
    const el = await render(10, 20);
    expect(pageButtons(el)).toEqual(['7', '8', '9', '10', '11', '12', '13']);
  });

  it('disables previous button on the first page', async () => {
    const el = await render(1, 5);
    const [prev] = Array.from(el.querySelectorAll('button'));
    expect(prev.disabled).toBe(true);
  });

  it('emits the selected page', async () => {
    const el = await render(2, 5);
    const emitted: number[] = [];
    fixture.componentInstance.pageChange.subscribe((p) => emitted.push(p));

    const buttons = Array.from(el.querySelectorAll('button'));
    buttons.find((b) => b.textContent?.trim() === '4')?.click();
    buttons[buttons.length - 1].click();

    expect(emitted).toEqual([4, 3]);
  });
});
