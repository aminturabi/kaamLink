import * as React from 'react';
import { X } from 'lucide-react';
import { cn } from '@/lib/utils';

interface DialogProps {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    title: string;
    description?: string;
    children: React.ReactNode;
    maxWidthClass?: string;
}

export function Dialog({
    open,
    onOpenChange,
    title,
    description,
    children,
    maxWidthClass = 'max-w-lg',
}: DialogProps) {
    if (!open) return null;

    return (
        <div
            className="fixed inset-0 z-50 flex items-center justify-center bg-[#142B45]/50 p-4 backdrop-blur-xs"
            role="dialog"
            aria-modal="true"
        >
            <div
                className={cn(
                    'max-h-[90vh] w-full overflow-y-auto rounded-xl border border-[#64748B]/25 bg-white p-6 shadow-xl',
                    maxWidthClass,
                )}
            >
                <div className="flex items-start justify-between gap-4 border-b border-[#64748B]/15 pb-3">
                    <div className="text-start">
                        <h2 className="text-lg font-bold text-[#142B45]">{title}</h2>
                        {description && <p className="mt-1 text-xs text-[#64748B]">{description}</p>}
                    </div>
                    <button
                        type="button"
                        onClick={() => onOpenChange(false)}
                        className="rounded-lg p-1.5 text-[#64748B] hover:bg-[#EAF3F8] hover:text-[#142B45]"
                        aria-label="Close"
                    >
                        <X className="h-4 w-4" />
                    </button>
                </div>
                <div className="pt-4">{children}</div>
            </div>
        </div>
    );
}
