import { api } from "@/lib/api";

export interface Material {
  id: number;
  material_name: string;
  material_price: number;
  stock: number;
  unit: string;
  material_type: string;
}

export const materialService = {
  list: (limit?: number) =>
  api
    .get<Material[]>("/api/materials", {
      params: { limit },
    })
    .then((res) => res.data),

  get: (id: number) =>
    api.get<Material>(`/api/materials/${id}`).then((res) => res.data),

  create: (
    data: Pick<
      Material,
      | "material_name"
      | "material_price"
      | "unit"
      | "material_type"
    >,
  ) => api.post<Material>("/api/materials", data).then((res) => res.data),

  update: (id: number, data: Partial<Material>) =>
    api.put<Material>(`/api/materials/${id}`, data).then((res) => res.data),

  delete: (id: number) => api.delete(`/api/materials/${id}`),
};
