import { HttpErrorResponse } from '@angular/common/http';

/** Tvar chybové odpovědi API (zakázky, poznámky, přihlášení). */
export interface ApiError {
  message: string;
  errors: Record<string, string>;
}

export function readApiError(error: unknown): ApiError {
  if (error instanceof HttpErrorResponse && error.error && typeof error.error === 'object') {
    const body = error.error as Partial<ApiError>;
    return {
      message: body.message ?? 'Požadavek se nepodařil.',
      errors: body.errors ?? {},
    };
  }
  return { message: 'Server je nedostupný. Zkuste to prosím znovu.', errors: {} };
}
