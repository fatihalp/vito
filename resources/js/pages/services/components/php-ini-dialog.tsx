import ConfigEditorSheet from '@/components/config-editor-sheet';
import { withQuery } from '@/lib/url';
import { Service } from '@/types/service';

export default function PhpIniDialog({
  open,
  onOpenChange,
  service,
  type,
}: {
  open: boolean;
  onOpenChange: (open: boolean) => void;
  service: Service;
  type: 'fpm' | 'cli';
}) {
  const url = `/servers/${service.server_id}/php/${service.id}/ini`;
  const payload = { type, version: service.version };

  return (
    <ConfigEditorSheet
      open={open}
      onOpenChange={onOpenChange}
      fileName={`${type} ini`}
      readUrl={withQuery(url, payload)}
      saveUrl={url}
      contentKey="ini"
      payload={payload}
    />
  );
}
