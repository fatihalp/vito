import { FormEvent, ReactNode, useRef, useState } from 'react';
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
import { Combobox } from '@/components/ui/combobox';
import axios from 'axios';
import { toast } from 'sonner';
import DatabaseUserSelect from '@/pages/database-users/components/database-user-select';

type UserMode = 'none' | 'new' | 'existing';

type CreateForm = {
  name: string;
  charset: string;
  collation: string;
  user_mode: UserMode;
  username: string;
  password: string;
  existing_user_id: string;
};

const generatePassword = (): string => {
  const alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
  const bytes = crypto.getRandomValues(new Uint8Array(32));
  return Array.from(bytes, (byte) => alphabet[byte % alphabet.length]).join('');
};

export default function CreateDatabase({
  server,
  withUser = false,
  defaultCharset,
  defaultCollation,
  onDatabaseCreated,
  children,
}: {
  server: number;
  withUser?: boolean;
  defaultCharset?: string;
  defaultCollation?: string;
  onDatabaseCreated?: () => void;
  children: ReactNode;
}) {
  const [open, setOpen] = useState(false);
  const [charsets, setCharsets] = useState<string[]>([]);
  const [collations, setCollations] = useState<string[]>([]);
  const [loadingCharsets, setLoadingCharsets] = useState(false);
  const [loadingCollations, setLoadingCollations] = useState(false);
  const fetchedServer = useRef<number | null>(null);
  const latestCollationRequest = useRef(0);

  const form = useForm<CreateForm>({
    name: '',
    charset: defaultCharset || '',
    collation: defaultCollation || '',
    user_mode: withUser ? 'new' : 'none',
    username: '',
    password: '',
    existing_user_id: '',
  });

  const handleUserModeChange = (mode: UserMode) => {
    form.setData((data) => ({
      ...data,
      user_mode: mode,
      username: mode === 'new' && !data.username ? data.name : data.username,
      password: mode === 'new' && !data.password ? generatePassword() : data.password,
    }));
  };

  const handleNameChange = (name: string) => {
    form.setData((data) => ({
      ...data,
      name,
      username: data.username === data.name ? name : data.username,
    }));
  };

  const resolveCollation = (list: string[], defaultCollation: string | null, current: string): string => {
    if (current && list.includes(current)) {
      return current;
    }
    if (defaultCollation && list.includes(defaultCollation)) {
      return defaultCollation;
    }
    return list[0] ?? '';
  };

  const fetchCollations = async (charset: string, current: string): Promise<void> => {
    const requestId = ++latestCollationRequest.current;
    setLoadingCollations(true);
    try {
      const response = await axios.get(`/servers/${server}/database/collations${charset ? `/${encodeURIComponent(charset)}` : ''}`);
      if (requestId !== latestCollationRequest.current) {
        return;
      }
      setCollations(response.data.list);
      form.setData('collation', resolveCollation(response.data.list, response.data.default, current));
    } catch {
      if (requestId !== latestCollationRequest.current) {
        return;
      }
      setCollations([]);
      form.setData('collation', '');
    } finally {
      if (requestId === latestCollationRequest.current) {
        setLoadingCollations(false);
      }
    }
  };

  const fetchCharsets = async () => {
    setCollations([]);
    setLoadingCharsets(true);
    try {
      const response = await axios.get(`/servers/${server}/database/charsets`);
      fetchedServer.current = server;
      setCharsets(response.data);

      if (form.data.charset && response.data.includes(form.data.charset)) {
        await fetchCollations(form.data.charset, form.data.collation);
      }
    } catch {
      toast.error('Could not load the charsets of the server.');
    } finally {
      setLoadingCharsets(false);
    }
  };

  const submit = (e: FormEvent) => {
    e.preventDefault();
    form.transform((data) => ({
      name: data.name,
      charset: data.charset,
      collation: data.collation,
      user: data.user_mode === 'existing',
      existing_user_id: data.user_mode === 'existing' ? data.existing_user_id : '',
      username: data.user_mode === 'new' ? data.username : '',
      password: data.user_mode === 'new' ? data.password : '',
    }));
    form.post(`/servers/${server}/database`, {
      onSuccess: () => {
        form.reset();
        setOpen(false);
        if (onDatabaseCreated) {
          onDatabaseCreated();
        }
      },
    });
  };

  const handleOpenChange = (open: boolean) => {
    setOpen(open);
    if (open && form.data.user_mode === 'new' && !form.data.password) {
      form.setData('password', generatePassword());
    }
    if (open && fetchedServer.current !== server) {
      fetchCharsets();
    }
  };

  const handleCharsetChange = (value: string) => {
    form.setData('charset', value);
    void fetchCollations(value, '');
  };

  return (
    <Dialog open={open} onOpenChange={handleOpenChange}>
      <DialogTrigger asChild>{children}</DialogTrigger>
      <DialogContent className="sm:max-w-lg">
        <DialogHeader>
          <DialogTitle>Create database</DialogTitle>
          <DialogDescription className="sr-only">Create new database</DialogDescription>
        </DialogHeader>
        <Form className="p-4" id="create-database-form" onSubmit={submit}>
          <FormFields>
            <FormField>
              <Label htmlFor="name">Name</Label>
              <Input type="text" id="name" name="name" value={form.data.name} onChange={(e) => handleNameChange(e.target.value)} />
              <InputError message={form.errors.name} />
            </FormField>
            <FormField>
              <Label htmlFor="charset">Charset</Label>
              <Select onValueChange={handleCharsetChange} value={form.data.charset}>
                <SelectTrigger id="charset">
                  <SelectValue placeholder="Select charset" />
                </SelectTrigger>
                <SelectContent>
                  {charsets.map((charset) => (
                    <SelectItem key={charset} value={charset}>
                      {charset}
                    </SelectItem>
                  ))}
                </SelectContent>
              </Select>
              <InputError message={form.errors.charset} />
            </FormField>
            <FormField>
              <Label htmlFor="collation">Collation</Label>
              <Combobox
                id="collation"
                items={collations.map((collation) => ({ value: collation, label: collation }))}
                value={form.data.collation}
                onValueChange={(value) => form.setData('collation', value)}
                placeholder="Select collation"
                searchText="Search collations..."
                noneFoundText="No collations found."
              />
              <InputError message={form.errors.collation} />
            </FormField>
            <FormField>
              <Label htmlFor="user_mode">Database user</Label>
              <Select onValueChange={(value) => handleUserModeChange(value as UserMode)} value={form.data.user_mode}>
                <SelectTrigger id="user_mode">
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value="none">No user</SelectItem>
                  <SelectItem value="new">Create a new user</SelectItem>
                  <SelectItem value="existing">Link an existing user</SelectItem>
                </SelectContent>
              </Select>
            </FormField>
            {form.data.user_mode === 'new' && (
              <>
                <FormField>
                  <Label htmlFor="username">Username</Label>
                  <Input type="text" id="username" name="username" value={form.data.username} onChange={(e) => form.setData('username', e.target.value)} />
                  <InputError message={form.errors.username} />
                </FormField>
                <FormField>
                  <Label htmlFor="password">Password</Label>
                  <div className="flex items-center gap-2">
                    <Input type="text" id="password" name="password" autoComplete="new-password" value={form.data.password} onChange={(e) => form.setData('password', e.target.value)} />
                    <Button type="button" variant="outline" onClick={() => form.setData('password', generatePassword())}>
                      Generate
                    </Button>
                  </div>
                  <InputError message={form.errors.password} />
                </FormField>
              </>
            )}
            {form.data.user_mode === 'existing' && (
              <FormField>
                <Label htmlFor="existing_user_id">Database User</Label>
                <DatabaseUserSelect
                  serverId={server}
                  value={form.data.existing_user_id}
                  onValueChange={(value) => form.setData('existing_user_id', value)}
                  create={true}
                />
                <InputError message={form.errors.existing_user_id} />
              </FormField>
            )}
          </FormFields>
        </Form>
        <DialogFooter>
          <DialogClose asChild>
            <Button type="button" variant="outline">
              Cancel
            </Button>
          </DialogClose>
          <Button type="button" onClick={submit} disabled={form.processing || loadingCharsets || loadingCollations}>
            {form.processing && <LoaderCircle className="animate-spin" />}
            Create
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  );
}
