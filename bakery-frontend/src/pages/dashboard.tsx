import { useAuthStore } from "@/stores/auth-store";
import { Roles } from "@/lib/roles";
import {
  Card,
  CardHeader,
  CardTitle,
  CardDescription,
  CardContent,
} from "@/components/ui/card";
import { QuickAction } from "@/pages/Quick Actions/quick-action";
import { Menu } from "@/pages/Cake Menu/menu";
import MaterialTable from "@/pages/Material Table/material-table";
import SupplyTable from "./Supply Table/supply-table";
import StockMovement from "./Stock Movement/page";

export default function DashboardPage() {
  const user = useAuthStore((s) => s.user);

  return (
    <div className="flex flex-col gap-6 text-black">
      {user?.role === Roles.Super_Admin && (
        <>
          <QuickAction />
          <Menu />
          <div className="w-full flex gap-6 justify-between items-stretch h-[955px]">
            <div className="flex-1 flex flex-col gap-6">
              <MaterialTable />
              <SupplyTable />
            </div>
            <StockMovement />
          </div>
        </>
      )}

      {user?.role === Roles.Admin && (
        <Card>
          <CardHeader>
            <CardTitle>Manajemen Stok</CardTitle>
            <CardDescription>Khusus Manager.</CardDescription>
          </CardHeader>
          <CardContent>
            Daftar produk yang stoknya menipis akan tampil di sini.
          </CardContent>
        </Card>
      )}

      {user?.role === Roles.Cashier && (
        <Card>
          <CardHeader>
            <CardTitle>Transaksi Hari Ini</CardTitle>
            <CardDescription>Ringkasan kasir.</CardDescription>
          </CardHeader>
          <CardContent>
            Jumlah transaksi yang sudah kamu proses hari ini akan tampil di
            sini.
          </CardContent>
        </Card>
      )}
    </div>
  );
}
