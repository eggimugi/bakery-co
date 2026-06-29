import { api } from "@/lib/api";
import { type Role } from "@/lib/roles";

export interface UserRoleItem {
  id: number;
  name: string;
  guard_name: string;
}

export interface User {
  id: number;
  name: string;
  email: string;
  email_verified_at: string | null;
  created_at: string;
  updated_at: string;
  roles: UserRoleItem[];
}

export interface CreateUserPayload {
  name: string;
  email: string;
  password: string;
  role: Role;
}

export interface UpdateUserPayload {
  name?: string;
  email?: string;
  password?: string;
}

export interface UpdateUserRolePayload {
  role: Role;
}

export interface DeleteUsersPayload {
  ids: number[];
}

export interface DeleteUsersResult {
  deleted: number[];
  not_found: number[];
  summary: {
    success_count: number;
    error_count: number;
  };
}

export const userService = {
  list: () => api.get<User[]>("/api/users").then((res) => res.data),

  get: (id: number) =>
    api.get<User>(`/api/users/${id}`).then((res) => res.data),

  create: (data: CreateUserPayload) =>
    api.post<User>("/api/users", data).then((res) => res.data),

  update: (id: number, data: UpdateUserPayload) =>
    api.put<User>(`/api/users/${id}`, data).then((res) => res.data),

  updateRole: (id: number, data: UpdateUserRolePayload) =>
    api.patch<User>(`/api/users/${id}/role`, data).then((res) => res.data),

  delete: (data: DeleteUsersPayload) =>
    api
      .delete<DeleteUsersResult>("/api/users", { data })
      .then((res) => res.data),
};
