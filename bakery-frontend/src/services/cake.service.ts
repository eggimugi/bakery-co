import { api } from "@/lib/api";

export interface Cake {
  id: number;
  cake_name: string;
  cake_price: number;
  stock: number;
  unit: string;
  cake_image: string;
  best_before: string;
  cake_flavour: string;
}

export const cakeService = {
  list: (limit?: number) =>
  api
    .get<Cake[]>("/api/cakes", {
      params: { limit },
    })
    .then((res) => res.data),

  get: (id: number) =>
    api.get<Cake>(`/api/products/${id}`).then((res) => res.data),

  create: (
    data: Pick<
      Cake,
      | "cake_name"
      | "cake_price"
      | "unit"
      | "cake_image"
      | "best_before"
      | "cake_flavour"
    >,
  ) => api.post<Cake>("/api/products", data).then((res) => res.data),

  update: (id: number, data: Partial<Cake>) =>
    api.put<Cake>(`/api/products/${id}`, data).then((res) => res.data),

  delete: (id: number) => api.delete(`/api/products/${id}`),
};
