import { useId } from 'react';
import { Area, AreaChart, XAxis, YAxis } from 'recharts';

import { Card, CardContent } from '@/components/ui/card';
import { ChartConfig, ChartContainer, ChartTooltip, ChartTooltipContent } from '@/components/ui/chart';
import { Button } from '@/components/ui/button';
import { ArrowUpRightIcon } from 'lucide-react';
import { Link } from '@inertiajs/react';
import { cn } from '@/lib/utils';

interface Props<T extends object> {
  title: string;
  color: string;
  dataKey: keyof T & string;
  label: string;
  capacity?: string;
  chartData: T[];
  link?: string;
  formatter?: (value: unknown, name: unknown) => string | number;
  single?: boolean;
  height?: 'small' | 'medium' | 'large';
  showXAxis?: boolean;
  valueFormatter?: (value: unknown) => string | number;
}

export function ResourceUsageChart<T extends object>({ title, color, dataKey, label, capacity, chartData, link, formatter, single, height, showXAxis, valueFormatter }: Props<T>) {
  const gradientId = useId();
  const resolvedHeight = height ?? (single ? 'large' : 'small');
  const heightClass = resolvedHeight === 'large' ? 'h-[400px]' : resolvedHeight === 'medium' ? 'h-[200px]' : 'h-[100px]';
  const xAxisVisible = showXAxis ?? single ?? false;
  const chartConfig = {
    [dataKey]: {
      label: label,
      color: color,
    },
  } satisfies ChartConfig;

  const validData = chartData.filter((row) => row[dataKey] != null);
  const latest = validData.length > 0 ? validData[validData.length - 1][dataKey] : null;

  return (
    <Card>
      <CardContent className="overflow-hidden p-0">
        <div className="flex items-start justify-between p-4">
          <div className="flex flex-col gap-1.5 py-1">
            <h2 className="text-muted-foreground text-sm">{title}</h2>
            <div className="flex flex-wrap items-baseline gap-x-2">
              <span className="text-3xl font-semibold tracking-tight tabular-nums">
                {latest != null
                  ? valueFormatter
                    ? valueFormatter(latest)
                    : formatter
                      ? formatter(latest, dataKey)
                      : (latest as number | string).toLocaleString('en-US')
                  : 'N/A'}
              </span>
              {capacity && <span className="text-muted-foreground text-sm tabular-nums">{capacity}</span>}
            </div>
          </div>
          {!single && link && (
            <Button variant="ghost" size="sm" className="text-brand" asChild>
              <Link href={link} aria-label={`View ${label}`}>View <ArrowUpRightIcon /></Link>
            </Button>
          )}
        </div>
        {validData.length === 0 ? (
          <div className={cn('text-muted-foreground flex aspect-auto w-full items-center justify-center rounded-b-xl border-t text-sm', heightClass)}>
            No data
          </div>
        ) : (
          <ChartContainer config={chartConfig} className={cn('aspect-auto w-full overflow-hidden rounded-b-xl', heightClass)}>
            <AreaChart accessibilityLayer data={validData} margin={{ left: 0, right: 0, top: 0, bottom: 0 }}>
              <defs>
                <linearGradient id={gradientId} x1="0" y1="0" x2="0" y2="1">
                  <stop offset="5%" stopColor={color} stopOpacity={0.32} />
                  <stop offset="95%" stopColor={color} stopOpacity={0.02} />
                </linearGradient>
              </defs>
              <YAxis hide />
              <XAxis
                hide={!xAxisVisible}
                dataKey="date"
                tickLine={false}
                axisLine={false}
                tickMargin={8}
                minTickGap={32}
                tickFormatter={(value) => {
                  const date = new Date(value);
                  return date.toLocaleDateString('en-US', {
                    hour: '2-digit',
                    minute: '2-digit',
                    month: 'short',
                    day: 'numeric',
                  });
                }}
              />
              <ChartTooltip
                cursor={true}
                content={
                  <ChartTooltipContent
                    labelFormatter={(value) => {
                      return new Date(String(value)).toLocaleDateString('en-US', {
                        hour: '2-digit',
                        minute: '2-digit',
                        month: 'short',
                        day: 'numeric',
                      });
                    }}
                    formatter={formatter}
                    indicator="dot"
                  />
                }
              />
              <Area dataKey={dataKey as string} type="monotone" fill={`url(#${gradientId})`} stroke={color} strokeWidth={2} isAnimationActive={false} />
            </AreaChart>
          </ChartContainer>
        )}
      </CardContent>
    </Card>
  );
}
