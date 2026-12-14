import { Head, useForm, usePage } from '@inertiajs/react';
import { useQueryClient } from '@tanstack/react-query';
import InputError from '@/components/ui/input-error';
import { Server } from '@/types/server';
import Container from '@/components/container';
import HeaderContainer from '@/components/header-container';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import ServerLayout from '@/layouts/server/layout';
import SiteBanners from '@/components/site-banners';
import { ExternalLinkIcon, PencilIcon, SlidersHorizontalIcon, TriangleAlertIcon } from 'lucide-react';
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/components/ui/tooltip';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import DateTime from '@/components/date-time';
import React, { type ReactNode } from 'react';
import { Site } from '@/types/site';
import { Badge } from '@/components/ui/badge';
import ChangeBranch from '@/pages/site-settings/components/branch';
import { SourceControl } from '@/types/source-control';
import CopyableBadge from '@/components/copyable-badge';
import ChangePHPVersion from '@/pages/site-settings/components/php-version';
import DeleteSite from '@/pages/site-settings/components/delete-site';
import VHost from '@/pages/site-settings/components/vhost';
import VHostPreview from '@/pages/site-settings/components/vhost-preview';
import ChangeSourceControl from '@/pages/site-settings/components/source-control';
import AttachSourceControl from '@/pages/site-settings/components/attach-source-control';
import SiteName from '@/pages/site-settings/components/site-name';
import BasicAuth from '@/pages/site-settings/components/basic-auth';
import WebDirectory from './components/web-directory';
import { useDialog } from '@/hooks/use-dialog';

function Section({ title, children }: { title: string; children: ReactNode }) {
  return (
    <Card className="overflow-hidden">
      <CardHeader className="px-3 py-2">
        <CardTitle className="text-sm">{title}</CardTitle>
      </CardHeader>
      <CardContent className="bg-background divide-y p-0">{children}</CardContent>
    </Card>
  );
}

function Field({ label, children }: { label: ReactNode; children: ReactNode }) {
  return (
    <div className="grid min-h-10 grid-cols-[8rem_minmax(0,1fr)] items-center gap-3 px-3 py-1.5 text-sm">
      <span className="text-muted-foreground">{typeof label === 'string' ? label : label}</span>
      <div className="flex min-w-0 flex-wrap items-center gap-1.5">{children}</div>
    </div>
  );
}

function Value({ children }: { children: ReactNode }) {
  return <span className="truncate">{children}</span>;
}

function EditButton({ children, ...props }: React.ComponentProps<typeof Button>) {
  return (
    <Button variant="outline" size="sm" className="h-6 max-w-full" {...props}>
      <span className="truncate">{children}</span>
      <PencilIcon className="text-muted-foreground size-3" />
    </Button>
  );
}

function ChangeSiteType({ site }: { site: Site }) {
  const [editing, setEditing] = React.useState(false);
  const form = useForm({ current_type: site.type, domain: site.domain, type: 'laravel' });
  const queryClient = useQueryClient();

  if (!editing) {
    return <EditButton onClick={() => setEditing(true)}>{site.type}</EditButton>;
  }

  return (
    <div className="flex flex-col gap-2">
      <span>Change {site.domain} from {site.type} to Laravel?</span>
      <span className="text-muted-foreground text-xs">Files, web directory and deployment scripts stay unchanged. No deployment will start.</span>
      <InputError message={Object.values(form.errors)[0]} />
      <div className="flex flex-wrap gap-2">
        <Button
          size="sm"
          disabled={form.processing}
          onClick={() =>
            form.patch(`/servers/${site.server_id}/sites/${site.id}/settings/type`, {
              preserveScroll: true,
              onSuccess: () => queryClient.invalidateQueries({ queryKey: ['sites'] }),
            })
          }
        >
          Change to Laravel
        </Button>
        <Button size="sm" variant="outline" disabled={form.processing} onClick={() => setEditing(false)}>
          Cancel
        </Button>
      </div>
    </div>
  );
}

export default function SiteSettings() {
  const dialog = useDialog();
  const page = usePage<{
    server: Server;
    site: Site;
    canUpdateName: boolean;
    canChangeToLaravel: boolean;
    sourceControl?: SourceControl;
    repositoryUrl: string | null;
    currentBranch?: string | null;
  }>();
  const { site, currentBranch, repositoryUrl } = page.props;

  return (
    <ServerLayout>
      <Head title={`Settings - ${site.domain}`} />

      <Container>
        <HeaderContainer>
          <Heading title={'Settings'} description={'Manage how this site is built, served and deployed'} />
        </HeaderContainer>

        <SiteBanners site={site} />

        <div className="grid grid-cols-1 items-start gap-3 lg:grid-cols-2 2xl:grid-cols-3">
          <Section title="General">
            <Field label={page.props.canUpdateName ? <label htmlFor="site-name">Site name</label> : 'Site name'}>
              {page.props.canUpdateName ? (
                <SiteName key={`${site.id}:${site.name ?? ''}`} site={site} />
              ) : (
                <Value>{site.name ?? site.domain}</Value>
              )}
            </Field>
            <Field label="Status">
              <Badge variant={site.status_color}>{site.status}</Badge>
              {site.suspended && <Badge variant="warning">suspended</Badge>}
            </Field>
            <Field label="Type">
              {page.props.canChangeToLaravel ? (
                <ChangeSiteType key={`${site.id}:${site.type}:${site.domain}`} site={site} />
              ) : (
                <Value>{site.type}</Value>
              )}
            </Field>
            <Field label="ID">
              <Value>{site.id}</Value>
            </Field>
            <Field label="User">
              <Value>{site.user}</Value>
            </Field>
            <Field label="Path">
              <CopyableBadge text={site.path} />
            </Field>
            <Field label="Created">
              <DateTime date={site.created_at} />
            </Field>
          </Section>

          <Section title="Git">
            <Field label="Source control">
              {site.source_control_id ? (
                <ChangeSourceControl site={site}>
                  <EditButton>{page.props.sourceControl?.provider}</EditButton>
                </ChangeSourceControl>
              ) : (
                <AttachSourceControl site={site}>
                  <EditButton>Attach</EditButton>
                </AttachSourceControl>
              )}
            </Field>
            <Field label="Repository">
              {repositoryUrl ? (
                <a
                  href={repositoryUrl}
                  target="_blank"
                  rel="noopener noreferrer"
                  className="text-foreground inline-flex min-w-0 items-center gap-1.5 font-medium underline underline-offset-2"
                >
                  <span className="truncate">{site.repository}</span>
                  <ExternalLinkIcon aria-hidden="true" className="size-3.5 shrink-0" />
                </a>
              ) : site.source_control_id ? (
                <ChangeSourceControl site={site}>
                  <EditButton>{site.repository || '-'}</EditButton>
                </ChangeSourceControl>
              ) : (
                <Value>{site.repository || '-'}</Value>
              )}
            </Field>
            <Field label="Branch">
              {site.source_control_id || site.branch ? (
                <ChangeBranch site={site}>
                  <EditButton>{site.branch}</EditButton>
                </ChangeBranch>
              ) : (
                <Value>-</Value>
              )}
              {currentBranch && currentBranch !== site.branch && (
                <Badge variant="warning" className="max-w-full overflow-hidden" title={`On server: ${currentBranch}`}>
                  <span className="truncate">On server: {currentBranch}</span>
                </Badge>
              )}
            </Field>
          </Section>

          <Section title="Web server">
            <Field label="Web directory">
              <WebDirectory site={site}>
                <EditButton>{site.web_directory || '/'}</EditButton>
              </WebDirectory>
            </Field>
            <Field
              label={
                <span className="flex items-center gap-1.5">
                  VHost
                  {site.has_custom_vhost_template && (
                    <TooltipProvider delayDuration={0}>
                      <Tooltip>
                        <TooltipTrigger asChild>
                          <TriangleAlertIcon className="text-destructive size-4" />
                        </TooltipTrigger>
                        <TooltipContent>You are using a custom vhost template</TooltipContent>
                      </Tooltip>
                    </TooltipProvider>
                  )}
                </span>
              }
            >
              <VHostPreview site={site}>
                <Button variant="outline" size="sm" className="h-6">
                  View
                </Button>
              </VHostPreview>
              <VHost site={site}>
                <EditButton>Template</EditButton>
              </VHost>
            </Field>
            <Field label="Basic auth">
              <BasicAuth site={site}>
                <EditButton>{site.basic_auth?.enabled ? `Enabled (${site.basic_auth.users.length})` : 'Disabled'}</EditButton>
              </BasicAuth>
            </Field>
            <Field label="PHP">
              {site.php_version ? (
                <>
                  <ChangePHPVersion site={site}>
                    <EditButton>{site.php_version}</EditButton>
                  </ChangePHPVersion>
                  {site.supports_php_settings && (
                    <Button variant="outline" size="sm" className="h-6" onClick={() => dialog.phpSettings.open({ site })}>
                      <SlidersHorizontalIcon className="text-muted-foreground size-3" />
                      Settings
                    </Button>
                  )}
                </>
              ) : (
                <Value>-</Value>
              )}
            </Field>
          </Section>
        </div>

        {!site.type_data?.is_self && (
          <Card className="flex-row flex-wrap items-center justify-between gap-3 px-4 py-3">
            <div className="flex flex-col gap-0.5">
              <span className="text-sm font-medium">{site.suspended ? 'Resume site' : 'Suspend site'}</span>
              <span className="text-muted-foreground text-sm">
                {site.suspended
                  ? 'This site is suspended and visitors receive a 503 response. Resume it to serve the site again.'
                  : 'Takes the site offline for visitors with a 503 response. Workers, cron jobs, databases and deployments keep running.'}
              </span>
            </div>
            <Button
              variant="outline"
              size="sm"
              onClick={() =>
                dialog.confirm.open({
                  title: site.suspended ? `Resume ${site.domain}?` : `Suspend ${site.domain}?`,
                  description: site.suspended
                    ? 'The site will be served to visitors again on all of its domains.'
                    : 'Visitors will receive a 503 response on all domains of this site until you resume it. Nothing is deleted and background services keep running.',
                  confirmLabel: site.suspended ? 'Resume site' : 'Suspend site',
                  method: 'post',
                  url: `/servers/${site.server_id}/sites/${site.id}/settings/toggle-suspension`,
                  data: { suspended: !site.suspended },
                })
              }
            >
              {site.suspended ? 'Resume site' : 'Suspend site'}
            </Button>
          </Card>
        )}

        {!site.type_data?.is_self && (
          <Card className="border-destructive/50 flex-row flex-wrap items-center justify-between gap-3 px-4 py-3">
            <div className="flex flex-col gap-0.5">
              <span className="text-sm font-medium">Delete site</span>
              <span className="text-muted-foreground text-sm">The site will be removed from Pure. Its files and physical server will remain untouched.</span>
            </div>
            <DeleteSite site={site}>
              <Button variant="destructive" size="sm">
                Delete site
              </Button>
            </DeleteSite>
          </Card>
        )}
      </Container>
    </ServerLayout>
  );
}
