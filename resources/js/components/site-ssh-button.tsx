import CopyableField from '@/components/copyable-field';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Popover, PopoverAnchor, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import { sshInstallerFilename, sshInstallerUrl } from '@/lib/ssh-installer';
import { ChevronDownIcon, DownloadIcon, TerminalIcon } from 'lucide-react';
import { useEffect, useState } from 'react';

const directOpenPreference = 'vito-ssh-open-directly';
const buttonClass = 'h-8 gap-1.5 px-2 text-xs';

export function SiteSshButton({ url, command }: { url: string; command: string }) {
  const [open, setOpen] = useState(false);
  const [openDirectly, setOpenDirectly] = useState(false);
  const [remember, setRemember] = useState(false);

  useEffect(() => {
    try {
      const saved = localStorage.getItem(directOpenPreference) === 'true';
      setOpenDirectly(saved);
      setRemember(saved);
    } catch {
      setOpenDirectly(false);
    }
  }, []);

  const launch = () => {
    setOpenDirectly(remember);
    try {
      localStorage.setItem(directOpenPreference, String(remember));
    } catch {
      return;
    }
  };

  return (
    <Popover open={open} onOpenChange={setOpen}>
      <PopoverAnchor asChild>
        <div className="flex shrink-0 items-center gap-0.5">
          {openDirectly && (
            <Button variant="outline" size="sm" className={buttonClass} asChild>
              <a href={url} aria-label="Open site in local SSH terminal">
                <TerminalIcon className="size-3.5" /> SSH
              </a>
            </Button>
          )}
          <PopoverTrigger asChild>
            <Button variant="outline" size="sm" className={buttonClass} aria-label="SSH connection options">
              {openDirectly ? (
                <ChevronDownIcon className="size-3.5" />
              ) : (
                <><TerminalIcon className="size-3.5" /> SSH</>
              )}
            </Button>
          </PopoverTrigger>
        </div>
      </PopoverAnchor>
      <PopoverContent align="end" className="flex w-88 max-w-[calc(100vw-1rem)] flex-col gap-4">
        <div className="flex flex-col gap-1">
          <h2 className="text-sm font-medium">Connect via SSH</h2>
          <p className="text-muted-foreground text-xs">Copy this command and run it in a terminal with OpenSSH, such as Terminal on macOS or Git Bash on Windows.</p>
          <CopyableField value={command} className="min-w-0" />
        </div>
        <div className="flex flex-col gap-2 border-t pt-3">
          <h3 className="text-sm font-medium">One-click setup on macOS</h3>
          <ol className="text-muted-foreground flex list-decimal flex-col gap-2 pl-4 text-xs">
            <li>
              <Button variant="link" size="sm" className="h-auto p-0 text-xs" asChild>
                <a href={sshInstallerUrl} download={sshInstallerFilename}><DownloadIcon className="size-3.5" /> Download Vito SSH installer</a>
              </Button>
            </li>
            <li>
              Run this in Terminal after downloading the installer to Downloads.
              <CopyableField value={`bash ~/Downloads/${sshInstallerFilename}`} className="mt-1 min-w-0" />
              If Apple asks to install Command Line Tools, install them and run the command again.
            </li>
            <li>Choose <strong>Open Terminal</strong> below, then approve the browser prompt and confirm the SSH destination.</li>
          </ol>
          <label className="flex items-center gap-2 text-xs">
            <Checkbox checked={remember} onCheckedChange={(checked) => setRemember(checked === true)} />
            Open directly next time on this browser
          </label>
          <Button size="sm" className="self-start" asChild>
            <a href={url} onClick={launch}><TerminalIcon className="size-3.5" /> Open Terminal</a>
          </Button>
        </div>
      </PopoverContent>
    </Popover>
  );
}
