import { api } from "@/lib/api";
import { type ProductionUser } from "./production.service";
import { type Supplier } from "./supplier.service";
import { type Material } from "./material.service";

interface detailSupply {
  id: number;
  supply_id: number;
  material_id: number;
  material_price: number;
  quantity: number;
  unit: string;
  material: Material;
}

export interface Supply {
  id: number;
  user_id: number;
  supplier_id: number;
  supply_date: string;
  cancelled_at: string | null;
  user: ProductionUser;
  supplier: Supplier;
  detail_supplies: detailSupply[];
}

interface CreateSupplyPayload {
  supplier_id: number;
  supply_date: string;
  items: {
    material_id: number;
    material_price: number;
    quantity: number;
    unit: string;
  }[];
}

export const supplyService = {
  list: (limit?: number) =>
    api
      .get<Supply[]>("/api/supplies", {
        params: { limit },
      })
      .then((res) => res.data),

  get: (id: number) =>
    api.get<Supply>(`/api/supplies/${id}`).then((res) => res.data),

  create: (data: CreateSupplyPayload) =>
    api.post<Supply>("/api/supplies", data).then((res) => res.data),

  update: (id: number, data: Partial<Supply>) =>
    api.put<Supply>(`/api/supplies/${id}`, data).then((res) => res.data),

  delete: (id: number) => api.delete(`/api/supplies/${id}`),
};
