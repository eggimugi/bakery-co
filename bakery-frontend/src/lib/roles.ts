export const Roles = {
  Super_Admin: "super_admin",
  Admin: "admin",
  Cashier: "cashier",
} as const;

export type Role = (typeof Roles)[keyof typeof Roles];

export const RoleLabels: Record<Role, string> = {
  [Roles.Super_Admin]: "Owner",
  [Roles.Admin]: "Manager",
  [Roles.Cashier]: "Cashier",
};

export function getRoleLabel(role: string): string {
  return RoleLabels[role as Role] ?? role;
}
