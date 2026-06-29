import { type NavItem } from "@/types/nav.type";
import { useState } from "react";
import { Link, Outlet, useNavigate, useLocation } from "react-router-dom";
import { useAuthStore } from "@/stores/auth-store";
import { getRoleLabel, Roles } from "@/lib/roles";
import { Button } from "@/components/ui/button";
import {
  PanelLeft,
  LayoutDashboard,
  Users,
  Microwave,
  ShoppingCart,
} from "lucide-react";
import { cn } from "@/lib/utils";

const NavMenu: NavItem[] = [
  { to: "/dashboard", label: "Dashboard", icon: LayoutDashboard },
  {
    to: "/staffs",
    label: "Staff",
    icon: Users,
    roles: [Roles.Super_Admin, Roles.Admin],
  },
  {
    to: "/productions",
    label: "Production",
    icon: Microwave,
    roles: [Roles.Super_Admin, Roles.Admin],
  },
  {
    to: "/orders",
    label: "Order",
    icon: ShoppingCart,
    roles: [Roles.Super_Admin, Roles.Admin, Roles.Cashier],
    children: [
      { to: "/orders/active", label: "Active Orders" },
      { to: "/orders/history", label: "History" },
    ],
  },
];

export default function DashboardLayout() {
  const [collapsed, setCollapsed] = useState(false);
  const user = useAuthStore((s) => s.user);
  const logout = useAuthStore((s) => s.logout);
  const navigate = useNavigate();
  const location = useLocation();

  async function handleLogout() {
    await logout();
    navigate("/login");
  }

  const visibleItems = NavMenu.filter(
    (item) => !item.roles || (user && item.roles.includes(user.role)),
  );

  return (
    <div className="flex h-screen overflow-hidden">
      <aside
        className={cn(
          "flex h-full flex-col bg-card transition-all duration-200 px-6 ",
          collapsed ? "w-20" : "w-64",
        )}
      >
        <div className="flex h-14 items-center justify-betweengap-2 font-semibold mb-6">
          {!collapsed && (
            <a href="/dashboard" className="text-xl text-primary">
              Bakery Co.
            </a>
          )}
          <Button
            variant="ghost"
            size="icon"
            className="ml-auto text-primary"
            onClick={() => setCollapsed((prev) => !prev)}
          >
            <PanelLeft className="size-4" />
          </Button>
        </div>

        <nav className="flex flex-1 flex-col gap-1">
          {visibleItems.map((item) => {
            const isActive =
              location.pathname === item.to ||
              location.pathname.startsWith(item.to + "/");

            return (
              <Link
                key={item.to}
                to={item.to}
                className={cn(
                  "flex items-center gap-2 rounded-md px-3 py-2 text-sm font-medium text-muted-foreground hover:bg-accent hover:text-accent-foreground",
                  isActive && "bg-accent text-accent-foreground",
                  collapsed && "justify-center",
                )}
                title={collapsed ? item.label : undefined}
              >
                <item.icon className="size-4 shrink-0" />
                {!collapsed && item.label}
              </Link>
            );
          })}
        </nav>

        <div className="pb-3">
          {!collapsed && (
            <div className="mb-2 px-1">
              <p className="text-sm font-medium">{user?.name}</p>
              <div className="flex gap-1 text-sm text-muted-foreground">
                <p>{user ? getRoleLabel(user.role) : ""}</p>
                <p>|</p>
                <p>{user ? user.email : ""}</p>
              </div>
            </div>
          )}
          <Button
            size="sm"
            className={cn("w-full bg-white/50 hover:bg-white/80", collapsed)}
            onClick={handleLogout}
          >
            {collapsed ? "⏻" : "Logout"}
          </Button>
        </div>
      </aside>
      <main className="flex flex-1 flex-col overflow-hidden">
        <div className="sticky top-0 bg-primary-foreground p-6 shrink-0">
          <h1 className="text-2xl font-semibold text-primary">
            Greetings, {user?.name}!
          </h1>
          <p className="text-sm text-muted-foreground">
            Sign in as {user ? getRoleLabel(user.role) : ""}
          </p>
        </div>
        <div className="flex-1 overflow-y-auto p-6">
          <Outlet />
        </div>
      </main>
    </div>
  );
}
