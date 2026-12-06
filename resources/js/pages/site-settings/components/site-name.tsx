import { useForm } from '@inertiajs/react';
import { useQueryClient } from '@tanstack/react-query';
import { Button } from '@/components/ui/button';
import { Form } from '@/components/ui/form';
import { Input } from '@/components/ui/input';
import InputError from '@/components/ui/input-error';
import { type Site } from '@/types/site';

export default function SiteName({ site }: { site: Site }) {
  const form = useForm({ name: site.name ?? '' });
  const queryClient = useQueryClient();

  return (
    <Form
      className="gap-1"
      onSubmit={(event) => {
        event.preventDefault();
        form.patch(`/servers/${site.server_id}/sites/${site.id}/settings/name`, {
          preserveScroll: true,
          onSuccess: () => queryClient.invalidateQueries({ queryKey: ['sites'] }),
        });
      }}
    >
      <div className="flex min-w-0 items-center gap-2">
        <Input
          id="site-name"
          type="text"
          maxLength={100}
          placeholder={site.domain}
          className="h-8"
          value={form.data.name}
          onChange={(event) => form.setData('name', event.target.value)}
          aria-invalid={Boolean(form.errors.name)}
          aria-describedby={form.errors.name ? 'site-name-error' : undefined}
        />
        <Button type="submit" size="sm" variant="outline" disabled={form.processing || !form.isDirty}>
          Save
        </Button>
      </div>
      <InputError id="site-name-error" message={form.errors.name} />
    </Form>
  );
}
