import MaterialTable from "../Material Table/material-table";
import ProductionTable from "../Production Table/production-table";
import BakeForm from "./bake-form";

export default function ProductionPage() {

  return (
    <div className="flex flex-col gap-6 text-primary-foreground">
      {/* Add Production Form */}
      <BakeForm />

      {/* Material List */}
      <MaterialTable />

      {/* Production List */}
      <ProductionTable />
    </div>
  );
}
