import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from "@/components/ui/card";
import {
  Field,
  FieldGroup,
  FieldLabel,
  FieldError,
} from "@/components/ui/field";
import { Input } from "@/components/ui/input";
import {
  Select,
  SelectContent,
  SelectGroup,
  SelectItem,
  SelectLabel,
  SelectTrigger,
  SelectValue,
} from "@/components/ui/select";
import { Calendar } from "@/components/ui/calendar";
import {
  Popover,
  PopoverContent,
  PopoverTrigger,
} from "@/components/ui/popover";
import { Button } from "@/components/ui/button";
import { ChevronDownIcon, Loader2 } from "lucide-react";
import { format } from "date-fns";

import { useState } from "react";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { cakeService } from "@/services/cake.service";
import {
  productionService,
  type CreateProductionPayload,
} from "@/services/production.service";
import { isAxiosError } from "axios";

interface FormErrors {
  cake_id?: string;
  quantity?: string;
  production_date?: string;
}

export default function BakeForm() {
  const queryClient = useQueryClient();

  const [cakeId, setCakeId] = useState<string>();
  const [quantity, setQuantity] = useState<string>("");
  const [date, setDate] = useState<Date | undefined>();
  const [errors, setErrors] = useState<FormErrors>({});

  const { data: cakes = [], isLoading: isLoadingCakes } = useQuery({
    queryKey: ["cakes"],
    queryFn: () => cakeService.list(),
  });

  const { mutate: bake, isPending: isBaking } = useMutation({
    mutationFn: (payload: CreateProductionPayload) =>
      productionService.create(payload),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["productions"] });
      queryClient.invalidateQueries({ queryKey: ["materials"] });
      resetForm();
    },
    onError: (error) => {
      if (isAxiosError(error) && error.response?.status === 422) {
        const messages: Record<string, string[]> =
          error.response.data.errors ?? {};
        setErrors({
          cake_id: messages.cake_id?.[0],
          quantity: messages.quantity?.[0],
          production_date: messages.production_date?.[0],
        });
      } else {
        setErrors({ quantity: "An error occurred; please try again." });
      }
    },
  });

  function resetForm() {
    setCakeId(undefined);
    setQuantity("");
    setDate(undefined);
    setErrors({});
  }

  function validate(): FormErrors {
    const next: FormErrors = {};

    if (!cakeId) next.cake_id = "Please select a cake first.";

    const qty = Number(quantity);
    if (!quantity || Number.isNaN(qty) || qty < 1) {
      next.quantity = "Quantity must be a number and at least 1.";
    }

    if (!date) next.production_date = "Please select a production date.";

    return next;
  }

  function handleSubmit(e: React.FormEvent) {
    e.preventDefault();

    const validationErrors = validate();
    setErrors(validationErrors);
    if (Object.keys(validationErrors).length > 0) return;

    bake({
      cake_id: Number(cakeId),
      quantity: Number(quantity),
      production_date: format(date as Date, "yyyy-MM-dd"),
    });
  }

  return (
    // Add Production Form
    <Card>
      <CardHeader>
        <CardTitle>Bake a cake</CardTitle>
        <CardDescription>
          Bake cakes to replenish the stock for sale.
        </CardDescription>
      </CardHeader>
      <CardContent className="px-0">
        <form onSubmit={handleSubmit}>
          <FieldGroup className="text-primary">
            <div className="flex flex-row gap-7">
              <Field>
                <FieldLabel htmlFor="cake">Cake</FieldLabel>
                <Select value={cakeId} onValueChange={setCakeId}>
                  <SelectTrigger id="cake" aria-invalid={!!errors.cake_id} className="border-b rounded-none">
                    <SelectValue
                      placeholder={
                        isLoadingCakes ? "Loading..." : "Select a cake"
                      }
                    />
                  </SelectTrigger>
                  <SelectContent>
                    <SelectGroup>
                      <SelectLabel>Cakes</SelectLabel>
                      {cakes.map((cake) => (
                        <SelectItem key={cake.id} value={String(cake.id)}>
                          {cake.cake_name}
                        </SelectItem>
                      ))}
                    </SelectGroup>
                  </SelectContent>
                </Select>
                {errors.cake_id && <FieldError>{errors.cake_id}</FieldError>}
              </Field>

              <Field>
                <FieldLabel htmlFor="quantity">Quantity</FieldLabel>
                <Input
                  id="quantity"
                  type="text"
                  inputMode="numeric"
                  placeholder="Enter quantity"
                  value={quantity}
                  onChange={(e) => {
                    const onlyDigits = e.target.value.replace(/\D/g, "");
                    setQuantity(onlyDigits);
                  }}
                  aria-invalid={!!errors.quantity}
                />
                {errors.quantity && <FieldError>{errors.quantity}</FieldError>}
              </Field>

              <Field>
                <FieldLabel htmlFor="date">Production Date</FieldLabel>
                <Popover>
                  <PopoverTrigger asChild>
                    <Button
                      id="date"
                      type="button"
                      variant="outline"
                      data-empty={!date}
                      aria-invalid={!!errors.production_date}
                      className="w-53 justify-between text-left font-normal data-[empty=true]:text-muted-foreground"
                    >
                      {date ? format(date, "PPP") : <span>Pick a date</span>}
                      <ChevronDownIcon />
                    </Button>
                  </PopoverTrigger>
                  <PopoverContent className="w-auto p-0" align="start">
                    <Calendar
                      mode="single"
                      selected={date}
                      onSelect={setDate}
                      defaultMonth={date}
                    />
                  </PopoverContent>
                </Popover>
                {errors.production_date && (
                  <FieldError>{errors.production_date}</FieldError>
                )}
              </Field>
            </div>

            <Field>
              <Button type="submit" disabled={isLoadingCakes || isBaking}>
                {isBaking && <Loader2 className="size-4 animate-spin" />}
                Bake
              </Button>
            </Field>
          </FieldGroup>
        </form>
      </CardContent>
    </Card>
  );
}
