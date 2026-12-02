import { ComponentFixture, TestBed } from '@angular/core/testing';
import { ConfirmDialog } from './confirm-dialog';
import { stubDialogElement } from './dialog-stub';

describe('ConfirmDialog', () => {
  let fixture: ComponentFixture<ConfirmDialog>;
  let events: string[];

  async function render(open: boolean) {
    fixture.componentRef.setInput('open', open);
    fixture.componentRef.setInput('message', 'Opravdu?');
    fixture.autoDetectChanges();
    await fixture.whenStable();
    return fixture.nativeElement as HTMLElement;
  }

  function dialog(el: HTMLElement): HTMLDialogElement {
    return el.querySelector('dialog')!;
  }

  beforeEach(async () => {
    stubDialogElement();
    await TestBed.configureTestingModule({ imports: [ConfirmDialog] }).compileComponents();
    fixture = TestBed.createComponent(ConfirmDialog);
    events = [];
    fixture.componentInstance.confirmed.subscribe(() => events.push('confirmed'));
    fixture.componentInstance.cancelled.subscribe(() => events.push('cancelled'));
  });

  it('opens and closes the native dialog according to the input', async () => {
    const el = await render(false);
    expect(dialog(el).open).toBe(false);

    fixture.componentRef.setInput('open', true);
    await fixture.whenStable();
    expect(dialog(el).open).toBe(true);
    expect(el.textContent).toContain('Opravdu?');
    expect(el.textContent).toContain('Potvrdit');

    fixture.componentRef.setInput('open', false);
    await fixture.whenStable();
    expect(dialog(el).open).toBe(false);
  });

  it('emits confirmed with a custom label', async () => {
    fixture.componentRef.setInput('confirmLabel', 'Změnit stav');
    const el = await render(true);

    const confirm = el.querySelector<HTMLButtonElement>('button.primary')!;
    expect(confirm.textContent?.trim()).toBe('Změnit stav');
    confirm.click();

    expect(events).toEqual(['confirmed']);
  });

  it('emits cancelled from the cancel button', async () => {
    const el = await render(true);

    Array.from(el.querySelectorAll('button'))
      .find((b) => b.textContent?.trim() === 'Zrušit')!
      .click();

    expect(events).toEqual(['cancelled']);
  });

  it('emits cancelled on Esc and leaves closing to the parent', async () => {
    const el = await render(true);

    const event = new Event('cancel', { cancelable: true });
    dialog(el).dispatchEvent(event);

    expect(events).toEqual(['cancelled']);
    expect(event.defaultPrevented).toBe(true);
  });
});
