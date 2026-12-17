import { Button } from '@/components/ui/button';
import { usePanelView } from '@/hooks/use-panel-view';

export default function PanelViewToggle({ label }: { label: string }) {
  const { advanced, setView } = usePanelView();

  return (
    <div className="flex rounded-md bg-muted/70 p-1 [&_button]:text-muted-foreground [&_button[aria-pressed=true]]:bg-card [&_button[aria-pressed=true]]:text-foreground [&_button[aria-pressed=true]]:shadow-sm" role="group" aria-label={label}>
      <Button size="sm" variant="ghost" aria-pressed={!advanced} onClick={() => setView('basic')}>Basic</Button>
      <Button size="sm" variant="ghost" aria-pressed={advanced} onClick={() => setView('advanced')}>Advanced</Button>
    </div>
  );
}
