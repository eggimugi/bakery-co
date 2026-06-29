import { useEffect } from "react";
import { RouterProvider } from "react-router-dom";
import { QueryClient, QueryClientProvider } from "@tanstack/react-query";
import { router } from "@/router";
import { useAuthStore } from "@/stores/auth-store";
import { GlobalAlert } from "./components/alert-global";

const queryClient = new QueryClient();

function App() {
  const fetchUser = useAuthStore((s) => s.fetchUser);
  const isInitialized = useAuthStore((s) => s.isInitialized);

  useEffect(() => {
    fetchUser();
  }, [fetchUser]);

  if (!isInitialized) {
    return (
      <div className="flex h-screen items-center justify-center text-sm text-muted-foreground">
        Loading...
      </div>
    );
  }

  return (
    <QueryClientProvider client={queryClient}>
      <GlobalAlert />
      <RouterProvider router={router} />
    </QueryClientProvider>
  );
}

export default App;
