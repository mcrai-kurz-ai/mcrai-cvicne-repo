import { ChangeDetectionStrategy, Component, OnInit } from '@angular/core';
import { ActivatedRoute } from '@angular/router';
import { AuthService } from '../core/auth.service';
import { ClientsService } from '../clients/clients.service';
import { formatDate } from '../shared/legacy-format';
import { InvoiceService } from './invoice.service';

@Component({
  selector: 'app-invoice-list',
  templateUrl: './invoice-list.component.html',
  standalone: false,
  changeDetection: ChangeDetectionStrategy.Eager,
})
export class InvoiceListComponent implements OnInit {
  invoices: any[] = [];
  clients: any[] = [];
  total = '';
  unpaid = '';
  client: any = '';
  paid: any = '';
  loading = false;
  error = '';

  constructor(
    private invoiceService: InvoiceService,
    private clientsService: ClientsService,
    private auth: AuthService,
    private route: ActivatedRoute,
  ) {}

  ngOnInit() {
    this.client = this.route.snapshot.queryParams['client'] || '';
    this.clientsService.getAllClients().subscribe((clients) => {
      this.clients = clients;
    });
    this.load();
  }

  load() {
    this.loading = true;
    this.error = '';
    this.invoiceService
      .getInvoices(this.client, this.paid)
      .then((data) => {
        this.invoices = data.invoices;
        this.total = data.total_text;
        this.unpaid = data.unpaid_text;
        this.loading = false;
      })
      .catch(() => {
        this.error = 'Nepodařilo se načíst faktury';
        this.loading = false;
      });
  }

  print(inv: any) {
    window.open('/legacy/invoice.php?id=' + inv.id + '&token=' + this.auth.token(), '_blank');
  }

  date(d: any) {
    return formatDate(d);
  }
}
