import { api } from "@/lib/api";
import { type ProductionUser } from "./production.service";
import { type Cake } from "./cake.service";
import { type Material } from "./material.service";

type StockableType = "App\\Models\\Material" | "App\\Models\\Cake";

type ReferenceType =
  | "App\\Models\\DetailSupply"
  | "App\\Models\\Production"
  | "App\\Models\\DetailOrder";

type StockMovementType =
  | "supply"
  | "supply_correction"
  | "usage"
  | "production"
  | "production_correction"
  | "production_cancell"
  | "production_cancelled"
  | "order"
  | "order_correction"
  | "order_cancelled";

const STOCK_MOVEMENT_TYPE_LABELS: Record<StockMovementType, string> = {
  supply: "Supply",
  supply_correction: "Supply Correction",
  usage: "Usage",
  production: "Production",
  production_correction: "Production Correction",
  production_cancell: "Production Cancelled",
  production_cancelled: "Production Cancelled",
  order: "Order",
  order_correction: "Order Correction",
  order_cancelled: "Order Cancelled",
};

export interface StockMovement {
  id: number;
  stockable_type: StockableType;
  stockable_id: number;
  quantity: number;
  type: StockMovementType;
  reference_type: ReferenceType;
  reference_id: number;
  note: string | null;
  user_id: number;
  user: ProductionUser;
  stockable: Material | Cake;
}

export function getStockableName(movement: StockMovement): string {
  if (movement.stockable_type === "App\\Models\\Material") {
    return (movement.stockable as Material).material_name;
  }
  return (movement.stockable as Cake).cake_name ?? "Unknown";
}

export function formatStockMovementType(type: StockMovementType): string {
  return STOCK_MOVEMENT_TYPE_LABELS[type] ?? type;
}

export const stockMovementsService = {
  list: () =>
    api.get<StockMovement[]>("/api/stock-movements").then((res) => res.data),
};
