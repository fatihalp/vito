import { FormEvent } from 'react';
import { useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { Dialog, DialogClose, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Form, FormField, FormFields } from '@/components/ui/form';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import InputError from '@/components/ui/input-error';
import { SiteResource } from '@/types/site-resource';

export default function ReplaceSiteDatabaseDialog({
  open,
  onOpenChange,
  serverId,
  siteId,
  resource,
}: {
  open: boolean;
  onOpenChange: (open: boolean) => void;
  serverId: number;
  siteId: number;
  resource: SiteResource;
}) {
  const currentDatabase = resource.environment?.DB_DATABASE;
  const form = useForm({ database_name: `site_${siteId}_${new Date().toISOString().slice(0, 10).replaceAll('-', '')}` });

  const submit = (e: FormEvent) => {
    e.preventDefault();
    form.post(`/servers/${serverId}/sites/${siteId}/resources/${resource.id}/replace-database`, {
      preserveScroll: true,
      onSuccess: () => onOpenChange(false),
    });
  };

  return (
    <Dialog open={open} onOpenChange={onOpenChange}>
      <DialogContent className="sm:max-w-lg" onCloseAutoFocus={(e) => e.preventDefault()}>
        <DialogHeader>
          <DialogTitle>Switch to a new database</DialogTitle>
          <DialogDescription>
            Creates a new empty database and user on {resource.server?.name ?? 'the same server'}, then points this site's DB_* variables to it. The
            current database{currentDatabase ? ` ${currentDatabase}` : ''}, its user and all of its data are kept untouched.
          </DialogDescription>
        </DialogHeader>
        <Form className="p-4" id="replace-site-database-form" onSubmit={submit}>
          <FormFields>
            <FormField>
              <Label htmlFor="database_name">New database name</Label>
              <Input id="database_name" value={form.data.database_name} onChange={(e) => form.setData('database_name', e.target.value)} />
              <InputError message={form.errors.database_name} />
            </FormField>
          </FormFields>
        </Form>
        <DialogFooter>
          <DialogClose asChild>
            <Button type="button" variant="outline">
              Cancel
            </Button>
          </DialogClose>
          <Button form="replace-site-database-form" type="submit" disabled={form.processing}>
            {form.processing && <LoaderCircle className="animate-spin" />}
            Switch database
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  );
}
