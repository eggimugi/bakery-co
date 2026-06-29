import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from "@/components/ui/card";
import {
  Field,
  FieldGroup,
  FieldLabel,
  FieldError,
} from "@/components/ui/field";
import { Input } from "@/components/ui/input";
import {
  Select,
  SelectContent,
  SelectGroup,
  SelectItem,
  SelectLabel,
  SelectTrigger,
  SelectValue,
} from "@/components/ui/select";
import { Button } from "@/components/ui/button";
import { Loader2 } from "lucide-react";

import { useState } from "react";
import { useMutation, useQueryClient } from "@tanstack/react-query";
import { isAxiosError } from "axios";
import { userService, type CreateUserPayload } from "@/services/user.service";
import { useAuthStore } from "@/stores/auth-store";
import { Roles, getRoleLabel, type Role } from "@/lib/roles";

interface FormErrors {
  name?: string;
  email?: string;
  password?: string;
  role?: string;
}

export default function StaffForm() {
  const queryClient = useQueryClient();
  const authUser = useAuthStore((s) => s.user);

  const [name, setName] = useState<string>("");
  const [email, setEmail] = useState<string>("");
  const [password, setPassword] = useState<string>("");
  const [role, setRole] = useState<string>("");
  const [errors, setErrors] = useState<FormErrors>({});

  const allowedRoles: Role[] =
    authUser?.role === Roles.Super_Admin
      ? [Roles.Super_Admin, Roles.Admin, Roles.Cashier]
      : [Roles.Cashier];

  const { mutate: createUser, isPending: isSubmitting } = useMutation({
    mutationFn: (payload: CreateUserPayload) => userService.create(payload),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["users"] });
      resetForm();
    },
    onError: (error) => {
      if (isAxiosError(error) && error.response?.status === 422) {
        const messages: Record<string, string[]> =
          error.response.data.errors ?? {};
        setErrors({
          name: messages.name?.[0],
          email: messages.email?.[0],
          password: messages.password?.[0],
          role: messages.role?.[0],
        });
      } else {
        setErrors({ name: "An error occurred; please try again." });
      }
    },
  });

  function resetForm() {
    setName("");
    setEmail("");
    setPassword("");
    setRole("");
    setErrors({});
  }

  function validate(): FormErrors {
    const next: FormErrors = {};

    if (!name) next.name = "Please enter a name.";
    if (!email) next.email = "Please enter an email.";
    if (!password) next.password = "Please enter a password.";
    else if (password.length < 8)
      next.password = "Password must be at least 8 characters.";
    if (!role) next.role = "Please select a role.";

    return next;
  }

  function handleSubmit(e: React.FormEvent) {
    e.preventDefault();

    const validationErrors = validate();
    setErrors(validationErrors);
    if (Object.keys(validationErrors).length > 0) return;

    createUser({
      name,
      email,
      password,
      role: role as Role,
    });
  }

  return (
    <Card>
      <CardHeader>
        <CardTitle>Add Staff</CardTitle>
        <CardDescription>Add a new staff member to the team.</CardDescription>
      </CardHeader>
      <CardContent className="px-0">
        <form onSubmit={handleSubmit}>
          <FieldGroup className="text-primary">
            <div className="flex flex-row gap-7">
              <Field>
                <FieldLabel htmlFor="name">Name</FieldLabel>
                <Input
                  id="name"
                  type="text"
                  placeholder="Enter name"
                  value={name}
                  onChange={(e) => setName(e.target.value)}
                  aria-invalid={!!errors.name}
                />
                {errors.name && <FieldError>{errors.name}</FieldError>}
              </Field>

              <Field>
                <FieldLabel htmlFor="email">Email</FieldLabel>
                <Input
                  id="email"
                  type="email"
                  placeholder="Enter email"
                  value={email}
                  onChange={(e) => setEmail(e.target.value)}
                  aria-invalid={!!errors.email}
                />
                {errors.email && <FieldError>{errors.email}</FieldError>}
              </Field>

              <Field>
                <FieldLabel htmlFor="password">Password</FieldLabel>
                <Input
                  id="password"
                  type="password"
                  placeholder="Enter password"
                  value={password}
                  onChange={(e) => setPassword(e.target.value)}
                  aria-invalid={!!errors.password}
                />
                {errors.password && <FieldError>{errors.password}</FieldError>}
              </Field>

              <Field>
                <FieldLabel htmlFor="role">Role</FieldLabel>
                <Select value={role} onValueChange={setRole}>
                  <SelectTrigger
                    id="role"
                    aria-invalid={!!errors.role}
                    className="border-b rounded-none"
                  >
                    <SelectValue placeholder="Select a role" />
                  </SelectTrigger>
                  <SelectContent>
                    <SelectGroup>
                      <SelectLabel>Roles</SelectLabel>
                      {allowedRoles.map((r) => (
                        <SelectItem key={r} value={r}>
                          {getRoleLabel(r)}
                        </SelectItem>
                      ))}
                    </SelectGroup>
                  </SelectContent>
                </Select>
                {errors.role && <FieldError>{errors.role}</FieldError>}
              </Field>
            </div>

            <Field>
              <Button type="submit" disabled={isSubmitting}>
                {isSubmitting && <Loader2 className="size-4 animate-spin" />}
                Add Staff
              </Button>
            </Field>
          </FieldGroup>
        </form>
      </CardContent>
    </Card>
  );
}
