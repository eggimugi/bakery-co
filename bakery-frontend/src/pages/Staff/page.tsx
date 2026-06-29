import StaffTable from "../Staff Table/staff-table";
import StaffForm from "./staff-form";

export default function StaffPage() {

  return (
    <div className="flex flex-col gap-6 text-primary-foreground">
        <StaffForm />
        <StaffTable />
    </div>
  );
}
