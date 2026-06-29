import { Button } from "@/components/ui/button";
import { CardContent } from "@/components/ui/card";
import { cakeService } from "@/services/cake.service";
import { useQuery } from "@tanstack/react-query";
import { cn } from "@/lib/utils";
import { type Cake } from "@/services/cake.service";

interface CakeMenuProps {
  searchQuery: string;
  unit: string;
  sortBy: string;
  availableOnly: boolean;
  onAdd: (cake: Cake) => void;
  hasOrderItems: boolean;
}

export default function CakeMenu({
  searchQuery,
  unit,
  sortBy,
  availableOnly,
  onAdd,
  hasOrderItems,
}: CakeMenuProps) {
  const { data: cakes, isLoading } = useQuery({
    queryKey: ["cakes"],
    queryFn: () => cakeService.list(),
  });

  if (isLoading) return <p>Loading...</p>;

  let filteredCakes = cakes?.filter((cake) => {
    const matchesSearch = cake.cake_name
      .toLowerCase()
      .includes(searchQuery.toLowerCase());
    const matchesUnit = unit ? cake.unit === unit : true;
    const matchesAvailability = availableOnly ? cake.stock > 0 : true;
    return matchesSearch && matchesUnit && matchesAvailability;
  });

  if (sortBy === "lowest") {
    filteredCakes = [...(filteredCakes ?? [])].sort(
      (a, b) => a.cake_price - b.cake_price
    );
  } else if (sortBy === "highest") {
    filteredCakes = [...(filteredCakes ?? [])].sort(
      (a, b) => b.cake_price - a.cake_price
    );
  }

  return (
    <CardContent
      className={cn(
        "grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 p-0",
        hasOrderItems ? "xl:grid-cols-3" : "xl:grid-cols-4"
      )}
    >
      {filteredCakes?.length === 0 && (
        <p className="col-span-full text-center text-muted-foreground">
          No cakes found.
        </p>
      )}
      {filteredCakes?.map((cake) => (
        <div
          key={cake.id}
          className="h-auto flex-col items-start gap-2 rounded-3xl p-6 bg-primary-foreground text-primary"
        >
          <div className="flex flex-col gap-2 w-full">
            <div className="flex justify-center w-full">
              <img
                src="/cake.png"
                alt={cake.cake_name}
                width="150"
                height="150"
              />
            </div>
            <div className="flex justify-between items-center w-full">
              <div className="flex flex-col">
                <span className="text-lg font-bold">{cake.cake_name}</span>
                <span className="font-medium">{cake.cake_flavour}</span>
              </div>
              <span className="text-lg font-bold">
                ${cake.cake_price.toFixed(2)}
              </span>
            </div>
            <div className="flex justify-between w-full">
              <div className="flex flex-col">
                <span className="font-medium">{cake.stock} in stock</span>
                <span className="font-medium">
                  Best before:{" "}
                  {new Date(cake.best_before).toLocaleDateString("en-US", {
                    day: "numeric",
                    month: "short",
                    year: "numeric",
                  })}
                </span>
              </div>
              <Button
                className="text-sm text-black h-10 self-center"
                onClick={() => onAdd(cake)}
                disabled={cake.stock <= 0}
              >
                Add
              </Button>
            </div>
          </div>
        </div>
      ))}
    </CardContent>
  );
}