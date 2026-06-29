import { type ColumnDef } from "@tanstack/react-table";
import type { User } from "@/services/user.service";
import { getRoleLabel, type Role } from "@/lib/roles";

export const columns: ColumnDef<User>[] = [
  {
    accessorKey: "name",
    header: "Name",
    cell: ({ row }) => row.original.name ?? "-",
  },
  {
    accessorKey: "email",
    header: "Email",
    cell: ({ row }) => {
      return (
        <span className="lowercase">{row.original.email ?? "-"}</span>
      )
    },
  },
  {
    id: "role",
    accessorFn: (row) => row.roles?.[0]?.name ?? "",
    header: "Role",
    cell: ({ row }) => {
      const role = row.original.roles?.[0]?.name as Role | undefined;
      return role ? getRoleLabel(role) : "-";
    },
  },
];
