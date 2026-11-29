import { Routes } from '@angular/router';
import { ClientListComponent } from './clients/client-list.component';
import { authGuard } from './core/auth.guard';
import { Dashboard } from './dashboard/dashboard';
import { Login } from './login/login';
import { OrderDetail } from './orders/order-detail/order-detail';
import { OrderForm } from './orders/order-form/order-form';
import { OrderList } from './orders/order-list/order-list';

export const routes: Routes = [
  { path: 'login', component: Login, title: 'Přihlášení' },
  {
    path: '',
    canActivate: [authGuard],
    children: [
      { path: '', component: Dashboard, title: 'Přehled' },
      { path: 'orders', component: OrderList, title: 'Zakázky' },
      { path: 'orders/new', component: OrderForm, title: 'Nová zakázka' },
      { path: 'orders/:id', component: OrderDetail, title: 'Zakázka' },
      { path: 'orders/:id/edit', component: OrderForm, title: 'Upravit zakázku' },
      { path: 'clients', component: ClientListComponent, title: 'Klienti' },
      {
        path: 'invoices',
        loadChildren: () => import('./invoices/invoices.module').then((m) => m.InvoicesModule),
        title: 'Faktury',
      },
    ],
  },
  { path: '**', redirectTo: '' },
];
