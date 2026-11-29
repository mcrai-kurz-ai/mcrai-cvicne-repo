import { HttpErrorResponse } from '@angular/common/http';
import { ComponentFixture, TestBed } from '@angular/core/testing';
import { provideRouter, Router } from '@angular/router';
import { of, throwError } from 'rxjs';
import { AuthService } from '../core/auth.service';
import { Login } from './login';

describe('Login', () => {
  let fixture: ComponentFixture<Login>;
  let login: ReturnType<typeof vi.fn>;

  beforeEach(async () => {
    login = vi.fn(() => of({}));
    await TestBed.configureTestingModule({
      imports: [Login],
      providers: [provideRouter([]), { provide: AuthService, useValue: { login } }],
    }).compileComponents();

    fixture = TestBed.createComponent(Login);
    fixture.autoDetectChanges();
    await fixture.whenStable();
  });

  function fill(email: string, password: string): void {
    const el = fixture.nativeElement as HTMLElement;
    const emailInput = el.querySelector<HTMLInputElement>('input[type=email]')!;
    const passwordInput = el.querySelector<HTMLInputElement>('input[type=password]')!;
    emailInput.value = email;
    emailInput.dispatchEvent(new Event('input'));
    passwordInput.value = password;
    passwordInput.dispatchEvent(new Event('input'));
  }

  function submit(): void {
    (fixture.nativeElement as HTMLElement)
      .querySelector('form')!
      .dispatchEvent(new Event('submit'));
  }

  it('requires e-mail and password', async () => {
    submit();
    await fixture.whenStable();

    expect(login).not.toHaveBeenCalled();
    expect((fixture.nativeElement as HTMLElement).textContent).toContain('Zadejte platný e-mail.');
  });

  it('logs in and redirects to dashboard', async () => {
    const navigate = vi.spyOn(TestBed.inject(Router), 'navigate').mockResolvedValue(true);

    fill('jana.novakova@mcrai.example', 'heslo123');
    submit();
    await fixture.whenStable();

    expect(login).toHaveBeenCalledWith('jana.novakova@mcrai.example', 'heslo123');
    expect(navigate).toHaveBeenCalledWith(['/']);
  });

  it('shows error message from the API', async () => {
    login.mockReturnValue(
      throwError(
        () =>
          new HttpErrorResponse({
            status: 401,
            error: { message: 'Nesprávný e-mail nebo heslo.', errors: {} },
          }),
      ),
    );

    fill('jana.novakova@mcrai.example', 'spatne');
    submit();
    await fixture.whenStable();

    expect((fixture.nativeElement as HTMLElement).textContent).toContain(
      'Nesprávný e-mail nebo heslo.',
    );
  });
});
