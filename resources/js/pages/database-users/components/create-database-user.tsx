import { FormEvent, ReactNode, useState } from 'react';
import {
  Dialog,
  DialogClose,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
  DialogTrigger,
} from '@/components/ui/dialog';
import { Form, FormField, FormFields } from '@/components/ui/form';
import { useForm } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { LoaderCircle } from 'lucide-react';
import { Label } from '@/components/ui/label';
import { Input } from '@/components/ui/input';
import InputError from '@/components/ui/input-error';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';

type CreateForm = {
  username: string;
  password: string;
  permission: string;
};

export default function CreateDatabaseUser({
  server,
  onDatabaseUserCreated,
  children,
}: {
  server: number;
  onDatabaseUserCreated?: () => void;
  children: ReactNode;
}) {
  const [open, setOpen] = useState(false);

  const form = useForm<CreateForm>({
    username: '',
    password: '',
    permission: 'protected',
  });

  const submit = (e: FormEvent) => {
    e.preventDefault();
    form.post(`/servers/${server}/database/users`, {
      onSuccess: () => {
        form.reset();
        setOpen(false);
        if (onDatabaseUserCreated) {
          onDatabaseUserCreated();
        }
      },
    });
  };

  const handleOpenChange = (open: boolean) => {
    setOpen(open);
  };

  return (
    <Dialog open={open} onOpenChange={handleOpenChange}>
      <DialogTrigger asChild>{children}</DialogTrigger>
      <DialogContent className="sm:max-w-lg">
        <DialogHeader>
          <DialogTitle>Create database user</DialogTitle>
          <DialogDescription className="sr-only">Create new database user</DialogDescription>
        </DialogHeader>
        <Form className="p-4" id="create-database-user-form" onSubmit={submit}>
          <FormFields>
            <FormField>
              <Label htmlFor="username">Username</Label>
              <Input
                type="text"
                id="username"
                name="username"
                value={form.data.username}
                onChange={(e) => form.setData('username', e.target.value)}
              />
              <InputError message={form.errors.username} />
            </FormField>
            <FormField>
              <Label htmlFor="password">Password</Label>
              <Input
                type="password"
                id="password"
                name="password"
                value={form.data.password}
                onChange={(e) => form.setData('password', e.target.value)}
              />
              <InputError message={form.errors.password} />
            </FormField>
            <FormField>
              <Label htmlFor="permission">Permission</Label>
              <Select value={form.data.permission} onValueChange={(value) => form.setData('permission', value)}>
                <SelectTrigger>
                  <SelectValue placeholder="Select permission" />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value="protected">Protected (No Delete/Drop)</SelectItem>
                  <SelectItem value="admin">Admin (Full Access)</SelectItem>
                  <SelectItem value="write">Write (No Drop/Truncate)</SelectItem>
                  <SelectItem value="read">Read Only</SelectItem>
                </SelectContent>
              </Select>
              <InputError message={form.errors.permission} />
            </FormField>
          </FormFields>
        </Form>
        <DialogFooter>
          <DialogClose asChild>
            <Button type="button" variant="outline">
              Cancel
            </Button>
          </DialogClose>
          <Button form="create-database-user-form" type="submit" disabled={form.processing}>
            {form.processing && <LoaderCircle className="animate-spin" />}
            Create
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  );
}
