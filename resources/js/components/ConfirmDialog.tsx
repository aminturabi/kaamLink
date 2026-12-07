import { Button } from '@/components/ui/button';
import { Dialog } from '@/components/ui/dialog';
import { useTranslation } from '@/hooks/useTranslation';

interface ConfirmDialogProps {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    onConfirm: () => void;
    processing?: boolean;
    title?: string;
    description?: string;
}

export function ConfirmDialog({
    open,
    onOpenChange,
    onConfirm,
    processing = false,
    title,
    description,
}: ConfirmDialogProps) {
    const { t } = useTranslation();

    return (
        <Dialog
            open={open}
            onOpenChange={onOpenChange}
            title={title ?? t('admin.common.confirm_delete_title')}
            description={description ?? t('admin.common.confirm_delete_body')}
            maxWidthClass="max-w-md"
        >
            <div className="flex justify-end gap-2 pt-2">
                <Button type="button" variant="outline" onClick={() => onOpenChange(false)} disabled={processing}>
                    {t('admin.common.cancel')}
                </Button>
                <Button
                    type="button"
                    onClick={onConfirm}
                    disabled={processing}
                    className="bg-red-600 text-white hover:bg-red-700"
                >
                    {t('admin.common.confirm')}
                </Button>
            </div>
        </Dialog>
    );
}
