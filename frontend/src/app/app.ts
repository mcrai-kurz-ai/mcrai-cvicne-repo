import { ChangeDetectionStrategy, Component, inject } from '@angular/core';
import { RouterLink, RouterLinkActive, RouterOutlet } from '@angular/router';
import { AuthService } from './core/auth.service';

@Component({
  selector: 'app-root',
  changeDetection: ChangeDetectionStrategy.Eager,
  imports: [RouterOutlet, RouterLink, RouterLinkActive],
  template: `
    @if (auth.isLoggedIn()) {
      <header class="topbar">
        <a class="brand" routerLink="/">Evidence zakázek</a>
        <nav>
          <a routerLink="/" routerLinkActive="active" [routerLinkActiveOptions]="{ exact: true }"
            >Přehled</a
          >
          <a routerLink="/orders" routerLinkActive="active">Zakázky</a>
          <a routerLink="/clients" routerLinkActive="active">Klienti</a>
          <a routerLink="/invoices" routerLinkActive="active">Faktury</a>
        </nav>
        <span class="user">{{ auth.user()?.name }}</span>
        <button type="button" class="btn small" (click)="auth.logout()">Odhlásit</button>
      </header>
    }
    <main class="content">
      <router-outlet />
    </main>
  `,
})
export class App {
  protected readonly auth = inject(AuthService);
}
