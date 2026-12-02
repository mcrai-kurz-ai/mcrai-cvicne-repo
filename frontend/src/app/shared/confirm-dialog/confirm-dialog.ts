import {
  ChangeDetectionStrategy,
  Component,
  ElementRef,
  afterRenderEffect,
  input,
  output,
  viewChild,
} from '@angular/core';

/**
 * Potvrzovací dialog nad nativním `<dialog>`. Otevření řídí rodič vstupem `open`;
 * dialog sám jen vyšle `confirmed` nebo `cancelled` (tlačítko „Zrušit“ i Esc).
 */
@Component({
  selector: 'app-confirm-dialog',
  templateUrl: './confirm-dialog.html',
  changeDetection: ChangeDetectionStrategy.OnPush,
})
export class ConfirmDialog {
  readonly open = input(false);
  readonly message = input('');
  readonly confirmLabel = input('Potvrdit');

  readonly confirmed = output<void>();
  readonly cancelled = output<void>();

  private readonly dialog = viewChild.required<ElementRef<HTMLDialogElement>>('dialog');

  constructor() {
    afterRenderEffect(() => {
      const dialog = this.dialog().nativeElement;
      if (this.open()) {
        if (!dialog.open) {
          dialog.showModal();
        }
      } else if (dialog.open) {
        dialog.close();
      }
    });
  }

  /** Esc: prohlížeč by dialog zavřel sám, stav ale řídí rodič přes `open`. */
  protected onCancel(event: Event): void {
    event.preventDefault();
    this.cancelled.emit();
  }
}
