import { Link } from '@inertiajs/react';

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

export function Pagination({ links }: { links: PaginationLink[] }) {
    if (links.length <= 3) return null;

    return (
        <nav className="mt-4 flex flex-wrap items-center justify-end gap-1" aria-label="Pagination">
            {links.map((link, idx) => {
                const cleanLabel = link.label
                    .replace(/&laquo;/g, '«')
                    .replace(/&raquo;/g, '»')
                    .replace(/<[^>]+>/g, '');

                if (!link.url) {
                    return (
                        <span
                            key={`${idx}-${cleanLabel}`}
                            className="rounded-lg px-3 py-1.5 text-xs text-[#64748B]/60"
                        >
                            {cleanLabel}
                        </span>
                    );
                }

                return (
                    <Link
                        key={`${idx}-${cleanLabel}`}
                        href={link.url}
                        preserveScroll
                        className={`rounded-lg px-3 py-1.5 text-xs font-medium transition-colors ${
                            link.active
                                ? 'bg-[#142B45] text-white'
                                : 'border border-[#64748B]/20 bg-white text-[#142B45] hover:bg-[#EAF3F8]'
                        }`}
                    >
                        {cleanLabel}
                    </Link>
                );
            })}
        </nav>
    );
}
