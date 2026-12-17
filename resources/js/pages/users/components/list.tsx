import { ColumnDef } from '@tanstack/react-table';
import type { User } from '@/types/user';
import { DataTable } from '@/components/data-table';
import { usePage } from '@inertiajs/react';
import UserActions from '@/pages/users/components/actions';
import DateTime from '@/components/date-time';
import { PaginatedData } from '@/types';
import { Badge } from '@/components/ui/badge';

const columns: ColumnDef<User>[] = [
  {
    accessorKey: 'name',
    header: 'Name',
    cell: ({ row }) => <span className="block max-w-36 font-medium whitespace-normal [overflow-wrap:anywhere]">{row.original.name}</span>,
    enableColumnFilter: true,
  },
  {
    accessorKey: 'email',
    header: 'Email',
    cell: ({ row }) => <span className="block max-w-48 whitespace-normal [overflow-wrap:anywhere]">{row.original.email}</span>,
    enableColumnFilter: true,
  },
  {
    id: 'projects',
    header: 'Project access',
    enableColumnFilter: false,
    enableSorting: false,
    cell: ({ row }) => {
      if (row.original.is_admin) {
        return <Badge variant="info" className="whitespace-normal">System administrator · All projects</Badge>;
      }
      const access = row.original.project_access ?? [];
      return (
        <div className="flex max-w-60 flex-wrap gap-1">
          {access.map((membership) => (
            <Badge key={membership.project_id} variant="outline" className="max-w-full text-xs font-normal whitespace-normal [overflow-wrap:anywhere]">
              {membership.name || `Project #${membership.project_id}`}{membership.role === 'owner' && ' · Owner'}
              {membership.server_ids && ` · ${membership.server_ids.length} selected`}
            </Badge>
          ))}
          {access.length === 0 && <span className="text-muted-foreground text-xs">No assigned projects</span>}
        </div>
      );
    },
  },
  {
    accessorKey: 'last_login_at',
    header: 'Last login',
    enableSorting: true,
    cell: ({ row }) => (
      <div className="flex flex-col gap-0.5 text-xs whitespace-normal [overflow-wrap:anywhere]">
        {row.original.last_login_at ? (
          <DateTime date={row.original.last_login_at} format="YYYY-MM-DD HH:mm" className="tabular-nums" />
        ) : (
          <span className="text-muted-foreground">Never</span>
        )}
        <span className="text-muted-foreground">
          {row.original.last_login_browser || 'Not recorded'} · {row.original.last_login_language || 'Not recorded'}
        </span>
      </div>
    ),
  },
  {
    accessorKey: 'last_activity_at',
    header: 'Last activity',
    enableSorting: true,
    cell: ({ row }) =>
      row.original.last_activity_at ? (
        <DateTime date={row.original.last_activity_at} format="YYYY-MM-DD HH:mm" className="block text-xs whitespace-normal tabular-nums" />
      ) : (
        <span className="text-xs text-muted-foreground">No activity yet</span>
      ),
  },
  {
    accessorKey: 'created_at',
    header: 'Created at',
    enableSorting: true,
    cell: ({ row }) => <DateTime date={row.original.created_at} format="YYYY-MM-DD HH:mm" className="block text-xs whitespace-normal tabular-nums" />,
  },
  {
    id: 'actions',
    enableColumnFilter: false,
    enableSorting: false,
    cell: ({ row }) => (
      <div className="flex items-center justify-end">
        <UserActions user={row.original} />
      </div>
    ),
  },
];

type Page = {
  users: PaginatedData<User>;
};

export default function UsersList() {
  const page = usePage<Page>();

  return <DataTable responsive columns={columns} paginatedData={page.props.users} />;
}
