import ConfigEditorSheet from '@/components/config-editor-sheet';
import { withQuery } from '@/lib/url';
import { ConfigPath, Service } from '@/types/service';

export default function ServiceConfigFileDialog({
  open,
  onOpenChange,
  service,
  configPath,
}: {
  open: boolean;
  onOpenChange: (open: boolean) => void;
  service: Service;
  configPath: ConfigPath;
}) {
  const url = `/servers/${service.server_id}/services/${service.id}/config`;
  const payload = { config_name: configPath.name };

  return (
    <ConfigEditorSheet
      open={open}
      onOpenChange={onOpenChange}
      fileName={configPath.name}
      readUrl={withQuery(url, payload)}
      saveUrl={url}
      contentKey="content"
      payload={payload}
    />
  );
}
