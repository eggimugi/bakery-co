import { type ColumnDef } from "@tanstack/react-table";
import { ArrowUpDown } from "lucide-react";
import { Button } from "@/components/ui/button";
import type { Supply } from "@/services/supply.service";
import { Badge } from "@/components/ui/badge";
import { format } from "date-fns/format";

export const columns: ColumnDef<Supply>[] = [
  {
    id: "supplier",
    accessorKey: "supplier.supplier_name",
    header: "Supplier",
    cell: ({ row }) => row.original.supplier?.supplier_name ?? "-",
  },
  {
    accessorKey: "user.name",
    header: "Recipient",
  },
  {
    id: "supplies",
    header: "Supplies",
    cell: ({ row }) => {
      const details = row.original.detail_supplies;

      return details.map((detail) => detail.material.material_name).join(", ");
    },
  },
  {
    accessorKey: "supply_date",
    header: ({ column }) => {
      return (
        <Button
          variant="ghost"
          onClick={() => column.toggleSorting(column.getIsSorted() === "asc")}
          className="px-0 py-0 has-[>svg]:px-0 hover:bg-transparent hover:text-inherit"
        >
          Supply Date
          <ArrowUpDown className="h-4 w-4" />
        </Button>
      );
    },
    cell: ({ row }) => {
      const date = row.getValue("supply_date") as string;
      return <div>{format(new Date(date), "PPP")}</div>;
    },
  },
  {
    accessorKey: "cancelled_at",
    header: "Status",
    cell: ({ row }) => {
      const cancelledAt = row.getValue("cancelled_at") as string | null;
      return cancelledAt ? (
        <Badge variant="destructive">Cancelled</Badge>
      ) : (
        <Badge variant="secondary">Accepted</Badge>
      );
    },
    filterFn: (row, columnId, filterValue) => {
      const cancelledAt = row.getValue(columnId) as string | null;
      const status = cancelledAt ? "cancelled" : "accepted";
      return status === filterValue;
    },
  },
];
