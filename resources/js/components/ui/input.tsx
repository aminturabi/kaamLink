import * as React from 'react';
import { cn } from '@/lib/utils';

export const Input = React.forwardRef<HTMLInputElement, React.InputHTMLAttributes<HTMLInputElement>>(
    ({ className, type, ...props }, ref) => {
        return (
            <input
                type={type}
                ref={ref}
                className={cn(
                    'flex h-10 w-full rounded-lg border border-[#64748B]/30 bg-white px-3 py-2 text-sm text-[#142B45] placeholder:text-[#64748B]/70 focus:border-[#16A6A1] focus:outline-none focus:ring-2 focus:ring-[#16A6A1]/30 disabled:cursor-not-allowed disabled:opacity-50',
                    className,
                )}
                {...props}
            />
        );
    },
);
Input.displayName = 'Input';
