import { HttpClient } from '@angular/common/http';
import { Injectable, computed, inject, signal } from '@angular/core';
import { Router } from '@angular/router';
import { Observable, tap } from 'rxjs';

export interface CurrentUser {
  id: number;
  name: string;
  email: string;
  role: 'admin' | 'user';
}

interface LoginResponse {
  token: string;
  user: CurrentUser;
}

const TOKEN_KEY = 'mcrai.token';
const USER_KEY = 'mcrai.user';

@Injectable({ providedIn: 'root' })
export class AuthService {
  private readonly http = inject(HttpClient);
  private readonly router = inject(Router);

  private readonly tokenState = signal<string | null>(localStorage.getItem(TOKEN_KEY));
  private readonly userState = signal<CurrentUser | null>(readStoredUser());

  readonly token = this.tokenState.asReadonly();
  readonly user = this.userState.asReadonly();
  readonly isLoggedIn = computed(() => this.tokenState() !== null);

  login(email: string, password: string): Observable<LoginResponse> {
    return this.http
      .post<LoginResponse>('/api/auth/login', { email, password })
      .pipe(tap((response) => this.store(response.token, response.user)));
  }

  logout(): void {
    if (this.tokenState() !== null) {
      this.http.post('/api/auth/logout', {}).subscribe({ error: () => undefined });
    }
    this.clear();
    void this.router.navigate(['/login']);
  }

  handleUnauthorized(): void {
    this.clear();
    void this.router.navigate(['/login']);
  }

  private store(token: string, user: CurrentUser): void {
    localStorage.setItem(TOKEN_KEY, token);
    localStorage.setItem(USER_KEY, JSON.stringify(user));
    this.tokenState.set(token);
    this.userState.set(user);
  }

  private clear(): void {
    localStorage.removeItem(TOKEN_KEY);
    localStorage.removeItem(USER_KEY);
    this.tokenState.set(null);
    this.userState.set(null);
  }
}

function readStoredUser(): CurrentUser | null {
  const stored = localStorage.getItem(USER_KEY);
  if (!stored) {
    return null;
  }
  try {
    return JSON.parse(stored) as CurrentUser;
  } catch {
    return null;
  }
}
