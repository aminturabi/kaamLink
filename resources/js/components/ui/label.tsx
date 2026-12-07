import * as React from 'react';
import { cn } from '@/lib/utils';

export const Label = React.forwardRef<HTMLLabelElement, React.LabelHTMLAttributes<HTMLLabelElement>>(
    ({ className, ...props }, ref) => (
        <label
            ref={ref}
            className={cn('block text-start text-sm font-medium leading-none text-[#142B45]', className)}
            {...props}
        />
    ),
);
Label.displayName = 'Label';
