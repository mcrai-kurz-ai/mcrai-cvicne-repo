export type OrderStatus = 'new' | 'in_progress' | 'done' | 'cancelled';

export const ORDER_STATUSES: OrderStatus[] = ['new', 'in_progress', 'done', 'cancelled'];

export interface EntityRef {
  id: number;
  name: string;
}

export interface Order {
  id: number;
  number: string;
  title: string;
  description: string | null;
  status: OrderStatus;
  price: number;
  /** RRRR-MM-DD */
  dueDate: string | null;
  createdAt: string;
  updatedAt: string | null;
  completedAt: string | null;
  client: EntityRef | null;
  assignee: EntityRef | null;
}

export interface OrderListResponse {
  items: Order[];
  total: number;
  page: number;
  perPage: number;
  pages: number;
}

export interface OrderListFilter {
  page: number;
  perPage: number;
  q?: string;
  clientId?: number | null;
  assignedTo?: number | null;
  status?: OrderStatus | null;
  /** RRRR-MM-DD, vytvořené v tento den nebo později */
  createdFrom?: string;
  /** RRRR-MM-DD, vytvořené v tento den nebo dříve (celý den včetně) */
  createdTo?: string;
}

export interface OrderInput {
  title: string;
  description: string | null;
  clientId: number;
  assigneeId: number | null;
  status: OrderStatus;
  price: number;
  dueDate: string | null;
}

export interface OrderNote {
  id: number;
  text: string;
  createdAt: string;
  author: EntityRef | null;
}
