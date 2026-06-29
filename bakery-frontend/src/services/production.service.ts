import { api } from "@/lib/api";
import type { Cake } from "@/services/cake.service";

export interface ProductionUser {
  id: number;
  name: string;
  email: string;
}

export interface Production {
  id: number;
  user_id: number;
  cake_id: number;
  quantity: number;
  production_date: string;
  cancelled_at: string | null;
  created_at: string;
  updated_at: string;
  cake: Cake;
  user: ProductionUser;
}

export interface CreateProductionPayload {
  cake_id: number;
  quantity: number;
  production_date: string;
}

export interface UpdateProductionPayload {
  production_date?: string;
  quantity?: number;
  reason?: string;
}

export interface CancelProductionsPayload {
  ids: number[];
  reason: string;
}

export interface CancelProductionsResult {
  cancelled: number[];
  not_found: number[];
  errors: string[];
}

export const productionService = {
  list: (limit?: number) =>
    api
      .get<Production[]>("/api/productions", {
        params: { limit },
      })
      .then((res) => res.data),

  get: (id: number) =>
    api.get<Production>(`/api/productions/${id}`).then((res) => res.data),

  create: (data: CreateProductionPayload) =>
    api.post<Production>("/api/productions", data).then((res) => res.data),

  update: (id: number, data: UpdateProductionPayload) =>
    api.put<Production>(`/api/productions/${id}`, data).then((res) => res.data),

  cancel: (data: CancelProductionsPayload) =>
    api
      .delete<CancelProductionsResult>("/api/productions", { data })
      .then((res) => res.data),
};
