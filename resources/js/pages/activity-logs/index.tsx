import { Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import { Badge } from '@/components/ui/badge';
import {
    PageTitle,
    Pagination,
    btnPrimary,
    inputClass,
} from '@/components/btm';
import type { Paginated } from '@/lib/btm';

type ActivityItem = {
    id: number;
    log_name: string | null;
    event: string | null;
    description: string;
    subject_type: string | null;
    subject_id: string | null;
    causer: { id: number; name: string; email: string } | null;
    old: Record<string, unknown> | null;
    new: Record<string, unknown> | null;
    properties: Record<string, unknown>;
    request_id: string | null;
    ip_address: string | null;
    user_agent: string | null;
    url: string | null;
    method: string | null;
    created_at: string | null;
};

type Filters = {
    q: string;
    log_name: string;
    event: string;
    from: string;
    to: string;
};

const formatJson = (value: unknown): string =>
    value === null || value === undefined
        ? '-'
        : JSON.stringify(value, null, 2);

export default function ActivityLogsIndex({
    items,
    filters,
    logNames,
    events,
}: {
    items: Paginated<ActivityItem>;
    filters: Filters;
    logNames: string[];
    events: string[];
}) {
    const [openId, setOpenId] = useState<number | null>(null);
    const hasFilter = Object.values(filters).some((value) => value !== '');

    return (
        <>
            <Head title="Log Aktivitas" />
            <div className="p-4">
                <PageTitle title="Log Aktivitas Pengguna" />

                <form
                    method="get"
                    action="/activity-logs"
                    className="mb-4 flex flex-wrap items-end gap-2"
                >
                    <input
                        name="q"
                        defaultValue={filters.q}
                        aria-label="Cari aktivitas"
                        placeholder="Cari deskripsi / aksi / pengguna…"
                        className={inputClass + ' max-w-xs'}
                    />
                    <select
                        name="log_name"
                        defaultValue={filters.log_name}
                        aria-label="Filter modul"
                        className={inputClass + ' max-w-[160px]'}
                    >
                        <option value="">Semua modul</option>
                        {logNames.map((name) => (
                            <option key={name} value={name}>
                                {name}
                            </option>
                        ))}
                    </select>
                    <select
                        name="event"
                        defaultValue={filters.event}
                        aria-label="Filter aksi"
                        className={inputClass + ' max-w-[200px]'}
                    >
                        <option value="">Semua aksi</option>
                        {events.map((event) => (
                            <option key={event} value={event}>
                                {event}
                            </option>
                        ))}
                    </select>
                    <input
                        type="date"
                        name="from"
                        defaultValue={filters.from}
                        aria-label="Dari tanggal"
                        className={inputClass + ' max-w-[160px]'}
                    />
                    <input
                        type="date"
                        name="to"
                        defaultValue={filters.to}
                        aria-label="Sampai tanggal"
                        className={inputClass + ' max-w-[160px]'}
                    />
                    <button type="submit" className={btnPrimary}>
                        Cari
                    </button>
                    {hasFilter && (
                        <Link
                            href="/activity-logs"
                            preserveScroll
                            className="self-center text-sm text-muted-foreground underline"
                        >
                            Reset
                        </Link>
                    )}
                </form>

                <div className="overflow-x-auto rounded-xl border">
                    <table className="w-full text-sm">
                        <thead className="bg-muted/50 text-left">
                            <tr>
                                <th scope="col" className="px-3 py-2">
                                    Waktu
                                </th>
                                <th scope="col" className="px-3 py-2">
                                    Pengguna
                                </th>
                                <th scope="col" className="px-3 py-2">
                                    Modul
                                </th>
                                <th scope="col" className="px-3 py-2">
                                    Aksi
                                </th>
                                <th scope="col" className="px-3 py-2">
                                    Deskripsi
                                </th>
                                <th scope="col" className="px-3 py-2">
                                    Subjek
                                </th>
                                <th scope="col" className="px-3 py-2">
                                    IP
                                </th>
                                <th scope="col" className="px-3 py-2">
                                    Detail
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {items.data.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={8}
                                        className="px-3 py-6 text-center text-muted-foreground"
                                    >
                                        Belum ada log aktivitas.
                                    </td>
                                </tr>
                            )}
                            {items.data.map((item) => {
                                const isOpen = openId === item.id;
                                const hasDetails =
                                    item.old !== null ||
                                    item.new !== null ||
                                    Object.keys(item.properties).length > 0 ||
                                    item.url !== null ||
                                    item.request_id !== null;

                                return (
                                    <ActivityRow
                                        key={item.id}
                                        item={item}
                                        isOpen={isOpen}
                                        hasDetails={hasDetails}
                                        onToggle={() =>
                                            setOpenId(isOpen ? null : item.id)
                                        }
                                    />
                                );
                            })}
                        </tbody>
                    </table>
                </div>

                <Pagination paginator={items} />
            </div>
        </>
    );
}

function ActivityRow({
    item,
    isOpen,
    hasDetails,
    onToggle,
}: {
    item: ActivityItem;
    isOpen: boolean;
    hasDetails: boolean;
    onToggle: () => void;
}) {
    return (
        <>
            <tr className="border-t align-top hover:bg-muted/30">
                <td className="px-3 py-2 whitespace-nowrap tabular-nums">
                    {item.created_at
                        ? new Date(item.created_at).toLocaleString('id-ID')
                        : '-'}
                </td>
                <td className="px-3 py-2">
                    {item.causer ? (
                        <div>
                            <div className="font-medium">
                                {item.causer.name}
                            </div>
                            <div className="text-xs text-muted-foreground">
                                {item.causer.email}
                            </div>
                        </div>
                    ) : (
                        <span className="text-muted-foreground">-</span>
                    )}
                </td>
                <td className="px-3 py-2">
                    {item.log_name ? (
                        <Badge variant="outline">{item.log_name}</Badge>
                    ) : (
                        '-'
                    )}
                </td>
                <td className="px-3 py-2 font-mono text-xs">
                    {item.event ?? '-'}
                </td>
                <td className="max-w-xs px-3 py-2">{item.description}</td>
                <td className="px-3 py-2">
                    {item.subject_type ? (
                        <span className="font-mono text-xs">
                            {item.subject_type}:{item.subject_id ?? '-'}
                        </span>
                    ) : (
                        <span className="text-muted-foreground">-</span>
                    )}
                </td>
                <td className="px-3 py-2 font-mono text-xs whitespace-nowrap">
                    {item.ip_address ?? '-'}
                </td>
                <td className="px-3 py-2">
                    {hasDetails && (
                        <button
                            type="button"
                            onClick={onToggle}
                            className="text-xs underline"
                            aria-expanded={isOpen}
                        >
                            {isOpen ? 'Tutup' : 'Lihat'}
                        </button>
                    )}
                </td>
            </tr>
            {isOpen && (
                <tr className="border-t bg-muted/20">
                    <td colSpan={8} className="px-3 py-3">
                        <div className="grid gap-3 md:grid-cols-2">
                            <div className="space-y-1 text-xs">
                                <div>
                                    <span className="text-muted-foreground">
                                        Request ID:{' '}
                                    </span>
                                    <span className="font-mono">
                                        {item.request_id ?? '-'}
                                    </span>
                                </div>
                                <div>
                                    <span className="text-muted-foreground">
                                        URL:{' '}
                                    </span>
                                    <span className="font-mono break-all">
                                        {item.method} {item.url ?? '-'}
                                    </span>
                                </div>
                                <div>
                                    <span className="text-muted-foreground">
                                        User agent:{' '}
                                    </span>
                                    <span className="break-all">
                                        {item.user_agent ?? '-'}
                                    </span>
                                </div>
                            </div>
                            {item.old !== null && (
                                <div>
                                    <div className="mb-1 text-xs font-medium text-muted-foreground">
                                        Nilai lama
                                    </div>
                                    <pre className="max-h-64 overflow-auto rounded-md border bg-background p-2 text-xs">
                                        {formatJson(item.old)}
                                    </pre>
                                </div>
                            )}
                            {item.new !== null && (
                                <div>
                                    <div className="mb-1 text-xs font-medium text-muted-foreground">
                                        Nilai baru
                                    </div>
                                    <pre className="max-h-64 overflow-auto rounded-md border bg-background p-2 text-xs">
                                        {formatJson(item.new)}
                                    </pre>
                                </div>
                            )}
                            {Object.keys(item.properties).length > 0 && (
                                <div className="md:col-span-2">
                                    <div className="mb-1 text-xs font-medium text-muted-foreground">
                                        Properti
                                    </div>
                                    <pre className="max-h-64 overflow-auto rounded-md border bg-background p-2 text-xs">
                                        {formatJson(item.properties)}
                                    </pre>
                                </div>
                            )}
                        </div>
                    </td>
                </tr>
            )}
        </>
    );
}
