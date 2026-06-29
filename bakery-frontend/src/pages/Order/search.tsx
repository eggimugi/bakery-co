import { Card } from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { SearchIcon } from "lucide-react";

interface SearchProps {
  value: string;
  onChange: (value: string) => void;
}

export default function Search({ value, onChange }: SearchProps) {
  return (
    <Card className="flex-row justify-center items-center py-3 px-6">
      <SearchIcon className="mr-2 h-6 w-6 text-muted-foreground" />
      <Input
        placeholder="Search for orders"
        className="caret-white text-primary"
        value={value}
        onChange={(e) => onChange(e.target.value)}
      />
    </Card>
  );
}
