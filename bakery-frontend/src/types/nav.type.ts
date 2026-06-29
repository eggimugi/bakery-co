import type { Role } from "@/lib/roles";
import type { LayoutDashboard } from "lucide-react";

export interface NavItem {
  to: string;
  label: string;
  icon: typeof LayoutDashboard;
  roles?: Role[];
  children?: { to: string; label: string; roles?: Role[] }[];
}