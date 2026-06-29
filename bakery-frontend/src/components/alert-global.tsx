import { Alert, AlertDescription, AlertTitle } from "@/components/ui/alert";
import { useAlertStore } from "@/stores/alert-store";

export function GlobalAlert() {
  const { message, type } = useAlertStore();

  if (!message) return null;

  return (
    <div className="fixed top-4 left-1/2 -translate-x-1/2 z-50 w-[90%] max-w-md">
      <div className="animate-in slide-in-from-top-2 fade-in duration-300">
        <Alert variant={type === "error" ? "destructive" : "default"}>
          <AlertTitle>{type === "error" ? "Error" : "Success"}</AlertTitle>
          <AlertDescription>{message}</AlertDescription>
        </Alert>
      </div>
    </div>
  );
}
