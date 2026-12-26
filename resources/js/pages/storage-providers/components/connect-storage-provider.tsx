import { ChevronDownIcon, LoaderCircle } from 'lucide-react';
import { Button } from '@/components/ui/button';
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
import { useForm, usePage } from '@inertiajs/react';
import { FormEventHandler, ReactNode, useEffect, useState } from 'react';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectGroup, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import InputError from '@/components/ui/input-error';
import { Form, FormField, FormFields } from '@/components/ui/form';
import { Input } from '@/components/ui/input';
import { Checkbox } from '@/components/ui/checkbox';
import { DynamicFieldConfig, DynamicFieldValue } from '@/types/dynamic-field-config';
import DynamicField from '@/components/ui/dynamic-field';
import { useConfigs } from '@/stores/bootstrap-store';
import { cn } from '@/lib/utils';
import { SharedData } from '@/types';
import { toast } from 'sonner';

type StorageProviderForm = {
  provider: string;
  name: string;
  global: boolean;
  [key: string]: DynamicFieldValue;
};

const S3_PRESETS = [
  {
    id: 'hetzner',
    label: 'Hetzner',
    defaultName: 'Hetzner Storage',
    apiUrl: 'https://fsn1.your-objectstorage.com',
    region: 'eu-central',
    hint: 'Endpoint: https://fsn1.your-objectstorage.com (or hel1, nbg1) | Network zone: eu-central',
  },
  {
    id: 'aws',
    label: 'AWS S3',
    defaultName: 'AWS S3 Storage',
    apiUrl: '',
    region: 'us-east-1',
    hint: 'Standard AWS S3 (API URL is left empty, Region: e.g. us-east-1, eu-west-1)',
  },
  {
    id: 'digitalocean',
    label: 'DigitalOcean',
    defaultName: 'DigitalOcean Spaces',
    apiUrl: 'https://fra1.digitaloceanspaces.com',
    region: 'fra1',
    hint: 'Endpoint: https://{region}.digitaloceanspaces.com | Region: e.g. fra1, nyc3, ams3',
  },
  {
    id: 'cloudflare',
    label: 'Cloudflare R2',
    defaultName: 'Cloudflare R2',
    apiUrl: 'https://<account_id>.r2.cloudflarestorage.com',
    region: 'auto',
    hint: 'Endpoint: https://<account_id>.r2.cloudflarestorage.com | Region: auto',
  },
  {
    id: 'custom',
    label: 'Custom S3',
    defaultName: 'S3 Storage',
    apiUrl: '',
    region: '',
    hint: '',
  },
];

const OPTIONAL_FIELD_NAMES = ['path', 'port', 'ssl', 'passive'];

export default function ConnectStorageProvider({
  defaultProvider,
  onProviderAdded,
  children,
}: {
  defaultProvider?: string;
  onProviderAdded?: () => void;
  children: ReactNode;
}) {
  const [open, setOpen] = useState(false);
  const [showOptional, setShowOptional] = useState(false);
  const [activePreset, setActivePreset] = useState<string | null>(null);

  const configs = useConfigs()!;
  const { auth } = usePage<SharedData>().props;

  const form = useForm<Required<StorageProviderForm>>({
    provider: defaultProvider || 's3',
    name: '',
    global: auth.projectScope === 'all',
    api_url: '',
    key: '',
    secret: '',
    region: '',
    bucket: '',
    path: '',
  });

  const selectPreset = (preset: (typeof S3_PRESETS)[number]) => {
    setActivePreset(preset.id);
    form.setData((prev) => {
      const isNameEmptyOrDefault =
        prev.name === '' || S3_PRESETS.some((p) => p.defaultName === prev.name);
      return {
        ...prev,
        name: isNameEmptyOrDefault ? preset.defaultName : prev.name,
        api_url: preset.id !== 'custom' ? preset.apiUrl : prev.api_url,
        region: preset.id !== 'custom' ? preset.region : prev.region,
      };
    });
  };

  const submit: FormEventHandler = (e) => {
    e.preventDefault();

    form.post("/settings/storage-providers", {
      onSuccess: () => {
        setOpen(false);
        if (onProviderAdded) {
          onProviderAdded();
        }
      },
      onError: (errors) => toast.error(Object.values(errors)[0]),
    });
  };

  useEffect(() => {
    const providerConfig = configs.storage_provider.providers[form.data.provider];
    if (providerConfig?.form) {
      providerConfig.form.forEach((field: DynamicFieldConfig) => {
        if (field.default !== undefined && (form.data[field.name] === '' || form.data[field.name] === undefined)) {
          form.setData(field.name, field.default);
        }
      });
    }
  }, [form.data.provider, configs]);

  useEffect(() => {
    const hasOptionalError = Object.keys(form.errors).some((key) => OPTIONAL_FIELD_NAMES.includes(key));
    if (hasOptionalError) {
      setShowOptional(true);
    }
  }, [form.errors]);

  const rawFields: DynamicFieldConfig[] = configs.storage_provider.providers[form.data.provider]?.form ?? [];
  const primaryFields = rawFields.filter((f) => !OPTIONAL_FIELD_NAMES.includes(f.name));
  const optionalFields = rawFields.filter((f) => OPTIONAL_FIELD_NAMES.includes(f.name));

  const currentPresetObj = S3_PRESETS.find((p) => p.id === activePreset);

  return (
    <Dialog open={open} onOpenChange={setOpen}>
      <DialogTrigger asChild>{children}</DialogTrigger>
      <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-lg">
        <DialogHeader>
          <DialogTitle>Connect to storage provider</DialogTitle>
          <DialogDescription className="sr-only">Connect to a new storage provider</DialogDescription>
        </DialogHeader>
        <Form
          id="create-storage-provider-form"
          onSubmit={submit}
          className="p-4 space-y-4"
          autoComplete="off"
          data-1p-ignore="true"
          data-lpignore="true"
          data-bwignore="true"
        >
          <FormFields>
            <FormField>
              <Label htmlFor="provider">Provider</Label>
              <Select
                value={form.data.provider}
                onValueChange={(value) => {
                  form.setData('provider', value);
                  form.clearErrors();
                  setActivePreset(null);
                }}
              >
                <SelectTrigger id="provider">
                  <SelectValue placeholder={'Select a provider'} />
                </SelectTrigger>
                <SelectContent>
                  <SelectGroup>
                    {Object.entries(configs.storage_provider.providers).map(([key, provider]) => (
                      <SelectItem key={key} value={key}>
                        {provider.label}
                      </SelectItem>
                    ))}
                  </SelectGroup>
                </SelectContent>
              </Select>
              <InputError message={form.errors.provider} />
            </FormField>

            {form.data.provider === 's3' && (
              <div className="rounded-lg border bg-muted/30 p-3 space-y-2">
                <div className="flex items-center justify-between">
                  <Label className="text-xs font-semibold text-foreground">S3 Service Preset</Label>
                  <span className="text-[11px] text-muted-foreground">{"Click to auto-fill endpoint & region"}</span>
                </div>
                <div className="flex flex-wrap gap-1.5">
                  {S3_PRESETS.map((p) => (
                    <Button
                      key={p.id}
                      type="button"
                      variant={activePreset === p.id ? 'default' : 'outline'}
                      size="sm"
                      className="h-7 text-xs px-2.5"
                      onClick={() => selectPreset(p)}
                    >
                      {p.label}
                    </Button>
                  ))}
                </div>
                {currentPresetObj?.hint && (
                  <p className="text-[11px] text-muted-foreground font-mono bg-background/80 rounded px-2 py-1 border">
                    {currentPresetObj.hint}
                  </p>
                )}
              </div>
            )}

            <FormField>
              <Label htmlFor="name">Name</Label>
              <Input
                type="text"
                name="name"
                id="name"
                autoComplete="off"
                data-1p-ignore="true"
                data-lpignore="true"
                data-bwignore="true"
                data-form-type="other"
                spellCheck={false}
                placeholder="e.g. Hetzner Storage or Backups"
                value={form.data.name}
                onChange={(e) => form.setData('name', e.target.value)}
              />
              <InputError message={form.errors.name} />
            </FormField>

            {primaryFields.map((field: DynamicFieldConfig) => (
              <DynamicField
                key={`field-${field.name}`}
                value={form.data[field.name]}
                onChange={(value) => form.setData(field.name, value)}
                config={field}
                error={form.errors[field.name]}
              />
            ))}

            <FormField>
              <div className="flex items-center space-x-3">
                <Checkbox
                  id="global"
                  name="global"
                  checked={form.data.global}
                  onClick={() => form.setData('global', !form.data.global)}
                />
                <Label htmlFor="global" className="text-xs font-normal">
                  Is global (accessible in all projects)
                </Label>
              </div>
              <InputError message={form.errors.global || form.errors.project} />
            </FormField>

            <div className="pt-1">
              <button
                type="button"
                onClick={() => setShowOptional(!showOptional)}
                className="flex items-center gap-1.5 text-xs text-muted-foreground hover:text-foreground font-medium py-1.5 transition-colors cursor-pointer"
              >
                <ChevronDownIcon className={cn('size-3.5 transition-transform duration-200', showOptional && 'rotate-180')} />
                <span>{showOptional ? "Hide optional fields" : "Show optional fields"}</span>
              </button>

              {showOptional && (
                <div className="mt-2 space-y-4 rounded-md border bg-muted/20 p-3 animate-in fade-in-50 duration-200">
                  {optionalFields.map((field: DynamicFieldConfig) => (
                    <DynamicField
                      key={`field-${field.name}`}
                      value={form.data[field.name]}
                      onChange={(value) => form.setData(field.name, value)}
                      config={field}
                      error={form.errors[field.name]}
                    />
                  ))}
                </div>
              )}
            </div>
          </FormFields>
        </Form>
        <DialogFooter>
          <DialogClose asChild>
            <Button type="button" variant="outline">
              Cancel
            </Button>
          </DialogClose>
          <Button type="button" onClick={submit} disabled={form.processing}>
            {form.processing && <LoaderCircle className="animate-spin" />}
            Connect
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  );
}
