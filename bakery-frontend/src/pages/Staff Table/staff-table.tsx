import { useQuery } from "@tanstack/react-query";
import { columns } from "./columns";
import { DataTable } from "./data-table";
import {
  Card,
  CardDescription,
  CardHeader,
  CardTitle,
} from "../../components/ui/card";
import { userService } from "@/services/user.service";

export default function StaffTable() {
  const { data: users = [], isLoading } = useQuery({
    queryKey: ["users"],
    queryFn: () => userService.list(),
  });

  if (isLoading) return <p>Loading...</p>;

  return (
    <Card className="w-full">
      <CardHeader>
        <CardTitle>Staff Management</CardTitle>
        <CardDescription>
          Manage staff members for Bakery Co.
        </CardDescription>
      </CardHeader>
      <DataTable columns={columns} data={users} />
    </Card>
  );
}
