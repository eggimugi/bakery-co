import { Link } from "react-router-dom";
import { cn } from "@/lib/utils";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Button } from "@/components/ui/button";
import { useQuery } from "@tanstack/react-query";
import { cakeService } from "@/services/cake.service";

export function Menu({ className }: { className?: string }) {
  const { data: cakes, isLoading } = useQuery({
    queryKey: ["cakes", 4],
    queryFn: () => cakeService.list(4),
  });

  if (isLoading) return <p>Loading...</p>;

  return (
    <Card className={cn("flex flex-col gap-4 text-white", className)}>
      {/* Left: Definitions */}
      <CardHeader className="flex-1 flex justify-between items-center p-0 mb-2">
        <CardTitle>Your cake menu</CardTitle>
        <Button asChild className="text-sm">
          <Link to="/menu">See all</Link>
        </Button>
      </CardHeader>

      {/* Right: Quick Actions */}
      <CardContent className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 p-0">
        {cakes?.map((cake) => {
          return (
            <Button
              key={cake.id}
              asChild
              className="h-auto flex-col items-start gap-2 rounded-3xl p-6"
            >
              <Link to={""} className="flex flex-col gap-2 w-full text-black">
                <div className="flex justify-center w-full">
                  <img
                    src="/cake.png"
                    alt={cake.cake_name}
                    width="200"
                    height="200"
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

                <div className="flex flex-col">
                  <span className="font-medium">{cake.stock} in stock</span>
                  <span className="font-medium">
                    Best before:{" "}
                    {new Date(cake.best_before).toLocaleDateString("en-GB", {
                      day: "numeric",
                      month: "short",
                      year: "numeric",
                    })}
                  </span>
                </div>
              </Link>
            </Button>
          );
        })}
      </CardContent>
    </Card>
  );
}
