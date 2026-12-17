import { ReactNode } from 'react';

export default function HeaderContainer({ children }: { children: ReactNode }) {
  return <div className="flex flex-wrap items-start justify-between gap-3">{children}</div>;
}
