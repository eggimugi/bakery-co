import { createBrowserRouter, Navigate } from "react-router-dom";
import { RequireAuth, RequireRole } from "@/components/auth/route-guards";
import { Roles } from "@/lib/roles";
import LoginPage from "@/pages/login";
import DashboardLayout from "@/layouts/dashboard-layout";
import DashboardPage from "@/pages/dashboard";
import ProductionPage from "@/pages/Production/page";
import PlaceholderPage from "@/pages/placeholder";
import UnauthorizedPage from "@/pages/unauthorized";
import OrderPage from "./pages/Order/page";
import StaffPage from "./pages/Staff/page";

export const router = createBrowserRouter([
  { path: "/login", element: <LoginPage /> },
  { path: "/unauthorized", element: <UnauthorizedPage /> },
  {
    element: <RequireAuth />,
    children: [
      {
        element: <DashboardLayout />,
        children: [
          { path: "/dashboard", element: <DashboardPage /> },
          {
            element: <RequireRole allowed={[Roles.Super_Admin]} />,
            children: [
              { path: "/users", element: <PlaceholderPage title="Pengguna" /> },
            ],
          },
          {
            element: (
              <RequireRole
                allowed={[Roles.Super_Admin, Roles.Admin, Roles.Cashier]}
              />
            ),
            children: [
              {
                path: "/transactions",
                element: <PlaceholderPage title="Transaksi" />,
              },
              {
                path: "/cakes",
                element: <PlaceholderPage title="Cake" />,
              },
              {
                path: "/compositions",
                element: <PlaceholderPage title="Composition" />,
              },
              {
                path: "/orders",
                element: <OrderPage />,
              },
            ],
          },
          {
            element: <RequireRole allowed={[Roles.Super_Admin, Roles.Admin]} />,
            children: [
              {
                path: "/staffs",
                element: <StaffPage />,
              },
              {
                path: "/materials",
                element: <PlaceholderPage title="Material" />,
              },
              {
                path: "/productions",
                element: <ProductionPage />,
              },
              {
                path: "/suppliers",
                element: <PlaceholderPage title="Supplier" />,
              },
              {
                path: "/supplies",
                element: <PlaceholderPage title="Supply" />,
              },
            ],
          },
        ],
      },
    ],
  },
  { path: "/", element: <Navigate to="/dashboard" replace /> },
]);
