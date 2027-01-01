import { Dialog, DialogClose, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Button } from '@/components/ui/button';
import { useForm } from '@inertiajs/react';
import { LoaderCircleIcon } from 'lucide-react';
import FormSuccessful from '@/components/form-successful';
import { FormEvent } from 'react';
import { DatabaseUser } from '@/types/database-user';
import InputError from '@/components/ui/input-error';
import { Form, FormField, FormFields } from '@/components/ui/form';
import { Label } from '@/components/ui/label';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';

export default function EditDatabaseUser({
  open,
  onOpenChange,
  databaseUser,
}: {
  open: boolean;
  onOpenChange: (open: boolean) => void;
  databaseUser: DatabaseUser;
}) {
  const form = useForm<{
    password: string;
    permission: string;
  }>({
    password: '',
    permission: databaseUser.permission,
  });

  const submit = (e: FormEvent) => {
    e.preventDefault();
    form.put(`/servers/${databaseUser.server_id}/database/users/${databaseUser.id}`, {
      onSuccess: () => onOpenChange(false),
    });
  };

  return (
    <Dialog open={open} onOpenChange={onOpenChange}>
      <DialogContent onCloseAutoFocus={(e) => e.preventDefault()}>
        <DialogHeader>
          <DialogTitle>Edit database user [{databaseUser.username}]</DialogTitle>
          <DialogDescription className="sr-only">Edit database user</DialogDescription>
        </DialogHeader>
        <Form id="edit-database-user-form" onSubmit={submit} className="p-4">
          <FormFields>
            <FormField>
              <Label htmlFor="password">New Password (leave blank to keep current)</Label>
              <Input id="password" type="password" value={form.data.password} onChange={(e) => form.setData('password', e.target.value)} />
              <InputError message={form.errors.password} />
            </FormField>

            <FormField>
              <Label htmlFor="permission">Permission</Label>
              <Select value={form.data.permission} onValueChange={(value) => form.setData('permission', value)}>
                <SelectTrigger className="w-full">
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
            <Button variant="outline">Cancel</Button>
          </DialogClose>
          <Button form="edit-database-user-form" type="submit" disabled={form.processing}>
            {form.processing && <LoaderCircleIcon className="animate-spin" />}
            <FormSuccessful successful={form.recentlySuccessful} />
            Save
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  );
}
