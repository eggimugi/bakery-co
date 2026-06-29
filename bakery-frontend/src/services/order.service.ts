import { api } from "@/lib/api";
import { type Cake } from "@/services/cake.service";

export type OrderStatus = "processing" | "completed" | "cancelled";

export interface DetailOrder {
  id: number;
  order_id: number;
  cake_id: number;
  cake_price: number;
  quantity: number;
  cake?: Cake;
}

export interface Order {
  id: number;
  user_id: number;
  order_date: string;
  order_status: OrderStatus;
  cancelled_at: string | null;
  detail_orders: DetailOrder[];
  user?: {
    id: number;
    name: string;
    email?: string;
  };
}

export interface CreateOrderPayload {
  order_date: string;
  items: {
    cake_id: number;
    quantity: number;
  }[];
}

export interface UpdateOrderPayload {
  order_date?: string;
  order_status?: OrderStatus;
  items?: {
    id: number;
    quantity: number;
  }[];
  reason?: string; // wajib kalau items diisi
}

export interface DeleteOrderPayload {
  ids: number[];
  reason: string;
}

export interface DeleteOrderResponse {
  cancelled: number[];
  not_cancellable: number[];
  not_found: number[];
  errors: string[];
}

export const orderService = {
  list: () => api.get<Order[]>("/api/orders").then((res) => res.data),

  get: (id: number) =>
    api.get<Order>(`/api/orders/${id}`).then((res) => res.data),

  create: (data: CreateOrderPayload) =>
    api.post<Order>("/api/orders", data).then((res) => res.data),

  update: (id: number, data: UpdateOrderPayload) =>
    api.put<Order>(`/api/orders/${id}`, data).then((res) => res.data),

  cancel: (data: DeleteOrderPayload) =>
    api
      .delete<DeleteOrderResponse>("/api/orders", { data })
      .then((res) => res.data),
};