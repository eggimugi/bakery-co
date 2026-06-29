"use client";
import { Button } from "@/components/ui/button";
import {
  Card,
  CardContent,
  CardFooter,
  CardHeader,
  CardTitle,
} from "@/components/ui/card";
import { orderService } from "@/services/order.service";
import { useMutation } from "@tanstack/react-query";
import { MinusIcon, PlusIcon, TrashIcon } from "lucide-react";
import { type Cake } from "@/services/cake.service";

export interface OrderItem {
  cake: Cake;
  quantity: number;
}

interface OrderDetailProps {
  items: OrderItem[];
  onIncrease: (cakeId: string | number) => void;
  onDecrease: (cakeId: string | number) => void;
  onRemove: (cakeId: string | number) => void;
  onOrderSuccess: () => void;
}

export default function OrderDetail({
  items,
  onIncrease,
  onDecrease,
  onRemove,
  onOrderSuccess,
}: OrderDetailProps) {
  const total = items.reduce(
    (sum, item) => sum + item.cake.cake_price * item.quantity,
    0,
  );

  const { mutate: submitOrder, isPending } = useMutation({
    mutationFn: () =>
      orderService.create({
        order_date: new Date().toISOString().split("T")[0],
        items: items.map((item) => ({
          cake_id: item.cake.id,
          quantity: item.quantity,
        })),
      }),
    onSuccess: () => {
      onOrderSuccess();
    },
  });

  return (
    <Card className="flex flex-col h-fit sticky top-4">
      <CardHeader>
        <CardTitle>Order Details</CardTitle>
      </CardHeader>

      <CardContent className="flex flex-col gap-4 text-primary px-0">
        {items.length === 0 && (
          <p className="text-sm text-muted-foreground">No items added yet.</p>
        )}

        {items.map((item) => (
          <div
            key={item.cake.id}
            className="flex items-center justify-between gap-2"
          >
            <div className="flex flex-col">
              <span className="font-medium">{item.cake.cake_name}</span>
              <span className="text-sm text-muted-foreground">
                ${item.cake.cake_price.toFixed(2)} x {item.quantity}
              </span>
            </div>

            <div className="flex items-center gap-2">
              <Button
                size="icon"
                className="h-7 w-7"
                onClick={() => onDecrease(item.cake.id)}
              >
                <MinusIcon className="h-3 w-3" />
              </Button>
              <span className="w-6 text-center">{item.quantity}</span>
              <Button
                size="icon"
                className="h-7 w-7"
                onClick={() => onIncrease(item.cake.id)}
              >
                <PlusIcon className="h-3 w-3" />
              </Button>
              <Button
                size="icon"
                variant="ghost"
                className="h-7 w-7 text-destructive"
                onClick={() => onRemove(item.cake.id)}
              >
                <TrashIcon className="h-3 w-3" />
              </Button>
            </div>
          </div>
        ))}
      </CardContent>

      <CardFooter className="flex flex-col gap-3 border-t pt-4 px-0 text-primary">
        <div className="flex justify-between w-full font-bold text-lg">
          <span>Total</span>
          <span>${total.toFixed(2)}</span>
        </div>
        <Button
          className="w-full"
          disabled={items.length === 0 || isPending}
          onClick={() => submitOrder()}
        >
          {isPending ? "Processing..." : "Order"}
        </Button>
      </CardFooter>
    </Card>
  );
}
