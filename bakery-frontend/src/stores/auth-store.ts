import { create } from "zustand";
import { api, setToken, clearToken, getToken } from "@/lib/api";
import type { Role } from "@/lib/roles";

export interface AuthUser {
  id: number;
  name: string;
  email: string;
  role: Role; 
}

interface RawAuthUser {
  id: number;
  name: string;
  email: string;
  roles: string[];
}

function normalizeUser(raw: RawAuthUser): AuthUser {
  return {
    id: raw.id,
    name: raw.name,
    email: raw.email,
    role: (raw.roles?.[0] ?? "") as Role,
  };
}

interface AuthState {
  user: AuthUser | null;
  isLoading: boolean;
  isInitialized: boolean;
  login: (email: string, password: string) => Promise<void>;
  logout: () => Promise<void>;
  fetchUser: () => Promise<void>;
}

export const useAuthStore = create<AuthState>((set) => ({
  user: null,
  isLoading: false,
  isInitialized: false,

  fetchUser: async () => {
    const token = getToken();
    if (!token) {
      set({ user: null, isInitialized: true });
      return;
    }
    try {
      const { data } = await api.get<RawAuthUser>("/api/user");
      set({ user: normalizeUser(data), isInitialized: true });
    } catch {
      clearToken();
      set({ user: null, isInitialized: true });
    }
  },

  login: async (email, password) => {
    set({ isLoading: true });
    try {
      const { data } = await api.post<{
        message: string;
        user: RawAuthUser;
        token: string;
      }>("/api/login", { email, password });

      setToken(data.token);
      set({ user: normalizeUser(data.user), isLoading: false });
    } catch (err) {
      set({ isLoading: false });
      throw err;
    }
  },

  logout: async () => {
    try {
      await api.post("/api/logout");
    } finally {
      clearToken();
      set({ user: null });
    }
  },
}));