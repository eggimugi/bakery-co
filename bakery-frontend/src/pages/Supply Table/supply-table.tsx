import { useQuery } from "@tanstack/react-query";
import { columns } from "./columns";
import { DataTable } from "./data-table";
import {
  Card,
  CardDescription,
  CardHeader,
  CardTitle,
} from "../../components/ui/card";
import { supplyService } from "@/services/supply.service";

export default function SupplyTable() {
  const { data: supplies = [], isLoading } = useQuery({
    queryKey: ["supplies"],
    queryFn: () => supplyService.list(),
  });

  if (isLoading) return <p>Loading...</p>;

  return (
    <Card className="w-full min-h-116.5">
      <CardHeader>
        <CardTitle>Supply Records</CardTitle>
        <CardDescription>
          See the records of Bakery Co. supply data.
        </CardDescription>
      </CardHeader>
      <DataTable columns={columns} data={supplies} />
    </Card>
  );
}
