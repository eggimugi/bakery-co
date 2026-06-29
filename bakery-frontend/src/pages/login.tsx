import { LoginForm } from "@/components/login-form";
import { useNavigate, useLocation } from "react-router-dom";
import { useAuthStore } from "@/stores/auth-store";
import { useAlertStore } from "@/stores/alert-store";

export default function LoginPage() {
  const login = useAuthStore((s) => s.login);
  const isLoading = useAuthStore((s) => s.isLoading);
  const showAlert = useAlertStore((s) => s.show);
  const navigate = useNavigate();
  const location = useLocation();

  const from =
    (location.state as { from?: Location })?.from?.pathname ?? "/dashboard";

  async function handleLogin(email: string, password: string) {
    try {
      await login(email, password);
      navigate(from, { replace: true });
    } catch {
      showAlert("Login failed: incorrect email or password", "error");
    }
  }

  return (
    <>
      <div className="flex min-h-svh flex-col items-center justify-center gap-6 bg-background p-6 md:p-10">
        <div className="w-full max-w-sm">
          <LoginForm onLogin={handleLogin} isLoading={isLoading}/>
        </div>
      </div>
    </>
  );
}
