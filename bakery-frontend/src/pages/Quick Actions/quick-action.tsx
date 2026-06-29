import {
  Package,
  Users,
  type LucideIcon,
  CakeSlice,
  Wheat,
  Microwave,
} from "lucide-react";
import { Link } from "react-router-dom";
import { cn } from "@/lib/utils";
import {
  Card,
  CardDescription,
  CardHeader,
  CardTitle,
} from "@/components/ui/card";
import { Button } from "@/components/ui/button";

interface QuickNavItem {
  label: string;
  href: string;
  icon: LucideIcon;
}

const quickNavItems: QuickNavItem[] = [
  { label: "Add Staff", href: "/products", icon: Users },
  { label: "Add Menu", href: "/orders", icon: CakeSlice },
  { label: "Material Stock", href: "/customers", icon: Wheat },
  { label: "Bake Cake", href: "/reports", icon: Microwave },
  { label: "Supply Data", href: "/settings", icon: Package },
];

export function QuickAction({ className }: { className?: string }) {
  return (
    <Card
      className={cn(
        "flex flex-col gap-4 md:flex-row md:items-center md:justify-between text-white",
        className,
      )}
    >
      {/* Left: Definitions */}
      <CardHeader className="flex-1 p-0">
        <CardTitle>Manage Bakery Co.</CardTitle>
        <CardDescription>What do you want to do?</CardDescription>
      </CardHeader>

      {/* Right: Quick Actions */}
      <div className="flex gap-2 overflow-x-auto pb-1 md:pb-0">
        {quickNavItems.map((item) => {
          const Icon = item.icon;
          return (
            <Button
              key={item.href}
              asChild
              className="h-30 w-30 shrink-0 flex-col gap-1.5 rounded-3xl"
            >
              <Link to={item.href} className="space-y-2 text-black">
                <Icon className="size-7" />
                <span className="font-medium">{item.label}</span>
              </Link>
            </Button>
          );
        })}
      </div>
    </Card>
  );
}
