import { create } from "zustand";

type AlertState = {
  message: string | null;
  type: "error" | "success" | null;
  show: (msg: string, type?: "error" | "success") => void;
  hide: () => void;
};

export const useAlertStore = create<AlertState>((set) => ({
  message: null,
  type: null,
  show: (msg, type = "error") =>
    set({ message: msg, type }),
  hide: () => set({ message: null, type: null }),
}));