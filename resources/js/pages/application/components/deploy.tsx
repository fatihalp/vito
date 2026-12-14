import { useForm } from '@inertiajs/react';
import { type ComponentProps } from 'react';
import { Button } from '@/components/ui/button';
import { LoaderCircleIcon, RocketIcon } from 'lucide-react';
import { toast } from 'sonner';
import { httpErrorMessage, validationErrorMessage } from '@/lib/request-error';
import { Site } from '@/types/site';

export default function Deploy({ site, variant }: { site: Site; variant?: ComponentProps<typeof Button>['variant'] }) {
  const form = useForm();
  const unavailable = site.is_proxied_site_type && (!site.port || !site.start_command);

  return (
    <Button
      variant={variant}
      disabled={form.processing || unavailable}
      aria-label={unavailable ? 'Configure a port and start command before deploying' : 'Deploy site'}
      title={unavailable ? 'Configure a port and start command before deploying' : undefined}
      onClick={() =>
        form.post(`/servers/${site.server_id}/sites/${site.id}/deploy`, {
          onError: (errors) => toast.error(Object.values(errors)[0]),
          onHttpException: ({ status, data }) => {
            if (typeof data === 'object' && data && typeof data.deployment_error === 'string') {
              toast.error(data.deployment_error, { duration: 15000 });
              return false;
            }

            const message = status === 422 ? validationErrorMessage(data) : undefined;
            toast.error(message ?? httpErrorMessage(status, `Deployment request failed (HTTP ${status}). Check deployment history before retrying.`));
            return false;
          },
        })
      }
    >
      {form.processing ? <LoaderCircleIcon className="animate-spin" /> : <RocketIcon />}
      {form.processing ? 'Deploying' : 'Deploy'}
    </Button>
  );
}
