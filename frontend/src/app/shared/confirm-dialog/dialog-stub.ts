/** Jen pro testy: jsdom neumí modální `<dialog>`, stačí přepínat atribut `open`. */
export function stubDialogElement(): void {
  HTMLDialogElement.prototype.showModal = function (this: HTMLDialogElement) {
    this.setAttribute('open', '');
  };
  HTMLDialogElement.prototype.close = function (this: HTMLDialogElement) {
    this.removeAttribute('open');
  };
}
