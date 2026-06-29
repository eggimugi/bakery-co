import { useQuery } from "@tanstack/react-query";
import { columns } from "./columns";
import { DataTable } from "./data-table";
import {
  Card,
  CardDescription,
  CardHeader,
  CardTitle,
} from "../../components/ui/card";
import { materialService } from "@/services/material.service";

export default function MaterialTable() {
  const { data: materials = [], isLoading } = useQuery({
    queryKey: ["materials"],
    queryFn: () => materialService.list(),
  });

  if (isLoading) return <p>Loading...</p>;

  return (
    <Card className="w-full min-h-116.5">
      <CardHeader>
        <CardTitle>Material Stock</CardTitle>
        <CardDescription>
          See the number of Bakery Co. material stocks.
        </CardDescription>
      </CardHeader>
      <DataTable columns={columns} data={materials} />
    </Card>
  );
}
