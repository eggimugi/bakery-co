import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from "@/components/ui/card";
import {
  formatStockMovementType,
  getStockableName,
  stockMovementsService,
} from "@/services/stock_movements.service";
import { useQuery } from "@tanstack/react-query";

export default function StockMovement() {
  const { data: stock_movements, isLoading } = useQuery({
    queryKey: ["stock_movements"],
    queryFn: () => stockMovementsService.list(),
  });

  if (isLoading) return <p>Loading...</p>;

  return (
    <Card className="w-90 h-full flex flex-col overflow-hidden">
      <CardHeader>
        <CardTitle>Stock Movement</CardTitle>
        <CardDescription>Track store stock usage</CardDescription>
      </CardHeader>
      <CardContent className="pl-0 text-primary flex flex-col flex-1 overflow-y-auto">
        {stock_movements?.map((movement) => (
          <div
            key={movement.id}
            className="flex justify-between items-center border-t border-t-primary/10 py-4"
          >
            <div>
              <p className="text-lg font-semibold">
                {formatStockMovementType(movement.type)}
              </p>
              <p>{getStockableName(movement)}</p>
            </div>
            <p className="font-semibold">
              {movement.quantity > 0 ? "+" : ""}
              {movement.quantity}
            </p>
          </div>
        ))}
      </CardContent>
    </Card>
  );
}
