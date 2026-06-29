import { api } from "@/lib/api";

export interface Supplier {
  id: number;
  supplier_name: string;
  supplier_address: string;
  supplier_phone: string;
}

export const supplierService = {
  list: (limit?: number) =>
    api
      .get<Supply[]>("/api/supplies", {
        params: { limit },
      })
      .then((res) => res.data),

  get: (id: number) =>
    api.get<Supply>(`/api/supplies/${id}`).then((res) => res.data),

  create: (
    data: Pick<
      Supply,
      "material_name" | "material_price" | "unit" | "material_type"
    >,
  ) => api.post<Supply>("/api/supplies", data).then((res) => res.data),

  update: (id: number, data: Partial<Supply>) =>
    api.put<Supply>(`/api/supplies/${id}`, data).then((res) => res.data),

  delete: (id: number) => api.delete(`/api/supplies/${id}`),
};
