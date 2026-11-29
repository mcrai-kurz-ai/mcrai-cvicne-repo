import { ChangeDetectionStrategy, Component, OnInit } from '@angular/core';
import { DecimalPipe } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { DomSanitizer, SafeHtml } from '@angular/platform-browser';
import { RouterLink } from '@angular/router';
import { ClientsService } from './clients.service';

@Component({
  selector: 'app-client-list',
  imports: [FormsModule, RouterLink, DecimalPipe],
  templateUrl: './client-list.component.html',
  changeDetection: ChangeDetectionStrategy.Eager,
})
export class ClientListComponent implements OnInit {
  data: any[] = [];
  total = 0;
  page = 1;
  q = '';
  sort = 'name';
  x: any = null;
  err = '';

  constructor(
    private clientsService: ClientsService,
    private sanitizer: DomSanitizer,
  ) {}

  ngOnInit(): void {
    this.load();
  }

  load(): void {
    this.clientsService.getClients(this.q, this.page, this.sort).subscribe((res) => {
      this.data = res.data;
      this.total = res.total;
    });
  }

  onSearch(): void {
    this.page = 1;
    this.load();
  }

  sortBy(col: string): void {
    this.sort = col;
    this.load();
  }

  pages(): number {
    return Math.ceil(this.total / 20);
  }

  go(p: number): void {
    this.page = p;
    this.load();
  }

  noteHtml(c: any): SafeHtml {
    return this.sanitizer.bypassSecurityTrustHtml(c.note || '');
  }

  newOne(): void {
    this.x = { name: '', ico: '', email: '', phone: '', address: '', note: '' };
    this.err = '';
  }

  edit(c: any): void {
    this.x = { ...c };
    this.err = '';
  }

  doIt(): void {
    this.clientsService.saveClient(this.x).subscribe({
      next: () => {
        this.x = null;
        this.load();
      },
      error: (e) => {
        this.err = e.error.error;
      },
    });
  }
}
