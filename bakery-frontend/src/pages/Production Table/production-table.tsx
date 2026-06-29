import { useQuery } from "@tanstack/react-query";
import { columns } from "./columns";
import { DataTable } from "./data-table";
import {
  Card,
  CardDescription,
  CardHeader,
  CardTitle,
} from "../../components/ui/card";
import { productionService } from "@/services/production.service";

export default function ProductionTable() {
  const { data: productions = [], isLoading } = useQuery({
    queryKey: ["productions"],
    queryFn: () => productionService.list(),
  });

  if (isLoading) return <p>Loading...</p>;

  return (
    <Card className="w-full">
      <CardHeader>
        <CardTitle>Production History</CardTitle>
        <CardDescription>
          See the production history of Bakery Co.
        </CardDescription>
      </CardHeader>
      <DataTable columns={columns} data={productions} />
    </Card>
  );
}
