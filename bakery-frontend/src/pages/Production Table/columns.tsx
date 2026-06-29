import { type ColumnDef } from "@tanstack/react-table";
import { ArrowUpDown } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Badge } from "@/components/ui/badge";
import { format } from "date-fns";
import type { Production } from "@/services/production.service";

export const columns: ColumnDef<Production>[] = [
  {
    accessorKey: "cake.cake_name",
    header: "Cake",
    cell: ({ row }) => row.original.cake?.cake_name ?? "-",
  },
  {
    accessorKey: "quantity",
    header: ({ column }) => {
      return (
        <Button
          variant="ghost"
          onClick={() => column.toggleSorting(column.getIsSorted() === "asc")}
          className="px-0 py-0 has-[>svg]:px-0 hover:bg-transparent hover:text-inherit"
        >
          Quantity
          <ArrowUpDown className="h-4 w-4" />
        </Button>
      );
    },
  },
  {
    accessorKey: "production_date",
    header: ({ column }) => {
      return (
        <Button
          variant="ghost"
          onClick={() => column.toggleSorting(column.getIsSorted() === "asc")}
          className="px-0 py-0 has-[>svg]:px-0 hover:bg-transparent hover:text-inherit"
        >
          Production Date
          <ArrowUpDown className="h-4 w-4" />
        </Button>
      );
    },
    cell: ({ row }) => {
      const date = row.getValue("production_date") as string;
      return <div>{format(new Date(date), "PPP")}</div>;
    },
  },
  {
    accessorKey: "user.name",
    header: "Produced By",
    cell: ({ row }) => row.original.user?.name ?? "-",
  },
  {
    accessorKey: "cancelled_at",
    header: "Status",
    cell: ({ row }) => {
      const cancelledAt = row.getValue("cancelled_at") as string | null;
      return cancelledAt ? (
        <Badge variant="destructive">Cancelled</Badge>
      ) : (
        <Badge variant="secondary">Produced</Badge>
      );
    },
    filterFn: (row, columnId, filterValue) => {
      const cancelledAt = row.getValue(columnId) as string | null;
      const status = cancelledAt ? "cancelled" : "produced";
      return status === filterValue;
    },
  },
];
