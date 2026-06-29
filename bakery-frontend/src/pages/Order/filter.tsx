import {
  Select,
  SelectContent,
  SelectGroup,
  SelectItem,
  SelectLabel,
  SelectSeparator,
  SelectTrigger,
  SelectValue,
} from "@/components/ui/select";
import { Toggle } from "@/components/ui/toggle";

interface FilterProps {
  unit: string;
  onUnitChange: (value: string) => void;
  sortBy: string;
  onSortByChange: (value: string) => void;
  availableOnly: boolean;
  onAvailableOnlyChange: (value: boolean) => void;
}

export default function Filter({
  unit,
  onUnitChange,
  sortBy,
  onSortByChange,
  availableOnly,
  onAvailableOnlyChange,
}: FilterProps) {
  return (
    <div className="flex gap-4">
      <Select
        value={unit}
        onValueChange={(value) => onUnitChange(value === "clear" ? "" : value)}
      >
        <SelectTrigger className="w-full max-w-48 bg-primary-foreground rounded-lg text-primary">
          <SelectValue placeholder="Select a unit" />
        </SelectTrigger>
        <SelectContent>
          <SelectGroup>
            <SelectLabel>Units</SelectLabel>
            <SelectItem value="piece">Piece</SelectItem>
            <SelectItem value="tray">Tray</SelectItem>
          </SelectGroup>
          <SelectSeparator />
          <SelectItem value="clear">Clear</SelectItem>
        </SelectContent>
      </Select>

      <Select
        value={sortBy}
        onValueChange={(value) => onSortByChange(value === "clear" ? "" : value)}
      >
        <SelectTrigger className="w-full max-w-48 bg-primary-foreground rounded-lg text-primary">
          <SelectValue placeholder="Sort by" />
        </SelectTrigger>
        <SelectContent>
          <SelectGroup>
            <SelectLabel>Sort by</SelectLabel>
            <SelectItem value="lowest">Lowest Price</SelectItem>
            <SelectItem value="highest">Highest Price</SelectItem>
          </SelectGroup>
          <SelectSeparator />
          <SelectItem value="clear">Clear</SelectItem>
        </SelectContent>
      </Select>

      <Toggle
        variant="outline"
        pressed={availableOnly}
        onPressedChange={onAvailableOnlyChange}
      >
        Available
      </Toggle>
    </div>
  );
}