import { Navigate, Outlet, useLocation } from "react-router-dom";
import { useAuthStore } from "@/stores/auth-store";
import type { Role } from "@/lib/roles";

export function RequireAuth() {
  const { user, isInitialized } = useAuthStore();
  const location = useLocation();

  if (!isInitialized) {
    return <div className="flex h-screen items-center justify-center text-sm text-muted-foreground">Memuat...</div>;
  }

  if (!user) {
    return <Navigate to="/login" state={{ from: location }} replace />;
  }

  return <Outlet />;
}

export function RequireRole({ allowed }: { allowed: Role[] }) {
  const { user } = useAuthStore();

  if (!user) return null;

  if (!allowed.includes(user.role)) {
    return <Navigate to="/unauthorized" replace />;
  }

  return <Outlet />;
}
