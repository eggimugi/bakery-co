import { useState, useEffect } from "react";
import CakeMenu from "./cake-menu";
import Filter from "./filter";
import Search from "./search";
import OrderDetail, { type OrderItem } from "./order-detail";
import { type Cake } from "@/services/cake.service";

export default function OrderPage() {
  const [searchQuery, setSearchQuery] = useState("");
  const [unit, setUnit] = useState("");
  const [sortBy, setSortBy] = useState("");
  const [availableOnly, setAvailableOnly] = useState(false);
  const [orderItems, setOrderItems] = useState<OrderItem[]>([]);
  const [showPanel, setShowPanel] = useState(false);
  const [isVisible, setIsVisible] = useState(false);
  const hasOrderItems = orderItems.length > 0;

  useEffect(() => {
    if (hasOrderItems) {
      // eslint-disable-next-line react-hooks/set-state-in-effect
      setShowPanel(true);
      const timeout = setTimeout(() => setIsVisible(true), 10);
      return () => clearTimeout(timeout);
    } else {
      setShowPanel(false);
      setIsVisible(false);
    }
  }, [hasOrderItems]);

  const handleAdd = (cake: Cake) => {
    setOrderItems((prev) => {
      const existing = prev.find((item) => item.cake.id === cake.id);
      if (existing) {
        return prev.map((item) =>
          item.cake.id === cake.id
            ? { ...item, quantity: item.quantity + 1 }
            : item,
        );
      }
      return [...prev, { cake, quantity: 1 }];
    });
  };

  const handleIncrease = (cakeId: string | number) => {
    setOrderItems((prev) =>
      prev.map((item) =>
        item.cake.id === cakeId
          ? { ...item, quantity: item.quantity + 1 }
          : item,
      ),
    );
  };

  const handleDecrease = (cakeId: string | number) => {
    setOrderItems((prev) =>
      prev
        .map((item) =>
          item.cake.id === cakeId
            ? { ...item, quantity: item.quantity - 1 }
            : item,
        )
        .filter((item) => item.quantity > 0),
    );
  };

  const handleRemove = (cakeId: string | number) => {
    setOrderItems((prev) => prev.filter((item) => item.cake.id !== cakeId));
  };

  return (
    <div className="flex h-full min-h-0 gap-6">
      {/* Kolom kiri: header fixed + area scroll */}
      <div className="flex min-h-0 flex-1 flex-col gap-6">
        {/* Header: fixed, tidak ikut scroll */}
        <div className="shrink-0 space-y-6">
          <Search value={searchQuery} onChange={setSearchQuery} />
          <Filter
            unit={unit}
            onUnitChange={setUnit}
            sortBy={sortBy}
            onSortByChange={setSortBy}
            availableOnly={availableOnly}
            onAvailableOnlyChange={setAvailableOnly}
          />
          <h1 className="text-2xl font-semibold">Cake Menu</h1>
        </div>

        {/* Hanya bagian ini yang scroll */}
        <div className="min-h-0 flex-1 overflow-y-auto pr-4">
          <CakeMenu
            searchQuery={searchQuery}
            unit={unit}
            sortBy={sortBy}
            availableOnly={availableOnly}
            onAdd={handleAdd}
            hasOrderItems={orderItems.length > 0}
          />
        </div>
      </div>

      {/* Panel kanan: fixed, tidak ikut scroll halaman, tinggi penuh kolom */}
      {showPanel && (
        <div
          className={`flex w-full max-w-sm shrink-0 flex-col transition-all duration-300 ease-out ${
            isVisible ? "opacity-100 translate-x-0" : "opacity-0 translate-x-8"
          }`}
        >
          <OrderDetail
            items={orderItems}
            onIncrease={handleIncrease}
            onDecrease={handleDecrease}
            onRemove={handleRemove}
            onOrderSuccess={() => setOrderItems([])}
          />
        </div>
      )}
    </div>
  );
}