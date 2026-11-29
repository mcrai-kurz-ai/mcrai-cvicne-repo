import { NgModule } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { RouterModule, Routes } from '@angular/router';
import { InvoiceListComponent } from './invoice-list.component';
import { InvoiceService } from './invoice.service';

const routes: Routes = [{ path: '', component: InvoiceListComponent }];

@NgModule({
  declarations: [InvoiceListComponent],
  imports: [CommonModule, FormsModule, RouterModule.forChild(routes)],
  providers: [InvoiceService],
})
export class InvoicesModule {}
