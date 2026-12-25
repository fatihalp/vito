import { FormEvent } from 'react';
import { useForm } from '@inertiajs/react';
import { useQuery } from '@tanstack/react-query';
import axios from 'axios';
import { LoaderCircleIcon } from 'lucide-react';
import { Editor, useMonaco } from '@/components/ui/code-editor';
import { Sheet, SheetClose, SheetContent, SheetDescription, SheetFooter, SheetHeader, SheetTitle } from '@/components/ui/sheet';
import { Form } from '@/components/ui/form';
import { Skeleton } from '@/components/ui/skeleton';
import { Button } from '@/components/ui/button';
import QueryError from '@/components/query-error';
import { registerIniLanguage } from '@/lib/editor';

export default function ConfigEditorSheet({
  open,
  onOpenChange,
  fileName,
  readUrl,
  saveUrl,
  contentKey,
  payload,
}: {
  open: boolean;
  onOpenChange: (open: boolean) => void;
  fileName: string;
  readUrl: string;
  saveUrl: string;
  contentKey: string;
  payload: Record<string, string>;
}) {
  const form = useForm<Record<string, string>>({ ...payload, [contentKey]: '' });

  const query = useQuery({
    queryKey: ['config-editor', readUrl],
    queryFn: async () => {
      const response = await axios.get<Record<string, string>>(readUrl);
      form.setData(contentKey, response.data[contentKey] ?? '');
      return response.data;
    },
    retry: false,
    enabled: open,
    gcTime: 0,
    refetchOnWindowFocus: false,
    refetchOnReconnect: false,
  });
  const isEditable = query.isSuccess && !query.isFetching;

  registerIniLanguage(useMonaco());

  const submit = (e: FormEvent) => {
    e.preventDefault();
    if (!isEditable) return;
    form.patch(saveUrl, { onSuccess: () => onOpenChange(false) });
  };

  return (
    <Sheet open={open} onOpenChange={onOpenChange}>
      <SheetContent className="sm:max-w-5xl" onCloseAutoFocus={(e) => e.preventDefault()}>
        <SheetHeader>
          <SheetTitle>Edit {fileName}</SheetTitle>
          <SheetDescription className="sr-only">Edit {fileName} for this service and save your changes.</SheetDescription>
        </SheetHeader>
        <Form id="config-editor-form" className="h-full" onSubmit={submit}>
          {isEditable ? (
            <Editor
              defaultLanguage="ini"
              value={form.data[contentKey]}
              className="h-full"
              onChange={(value) => form.setData(contentKey, value ?? '')}
              options={{ fontSize: 15 }}
            />
          ) : query.isError && !query.isFetching ? (
            <QueryError message={`Failed to load ${fileName}.`} onRetry={() => void query.refetch()} />
          ) : (
            <Skeleton className="h-full w-full rounded-none" />
          )}
        </Form>
        <SheetFooter>
          <div className="flex items-center gap-2">
            <Button form="config-editor-form" type="submit" disabled={form.processing || !isEditable}>
              {form.processing && <LoaderCircleIcon className="animate-spin" />}
              Save
            </Button>
            <SheetClose asChild>
              <Button variant="outline">Cancel</Button>
            </SheetClose>
          </div>
        </SheetFooter>
      </SheetContent>
    </Sheet>
  );
}
