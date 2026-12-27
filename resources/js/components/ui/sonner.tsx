import ConfirmDialog from '@/components/confirm-dialog';
import { useFlashToast } from '@/hooks/use-flash-toast';
import { useAppearance } from '@/hooks/use-appearance';
import { Toaster as Sonner, type ToasterProps } from 'sonner';

function Toaster({ ...props }: ToasterProps) {
    const { appearance } = useAppearance();
    const { receiptConfirmation, confirmReceipt, dismissReceipt } =
        useFlashToast();

    return (
        <>
            <Sonner
                theme={appearance}
                className="toaster group"
                position="bottom-right"
                style={
                    {
                        '--normal-bg': 'var(--popover)',
                        '--normal-text': 'var(--popover-foreground)',
                        '--normal-border': 'var(--border)',
                    } as React.CSSProperties
                }
                {...props}
            />
            <ConfirmDialog
                open={receiptConfirmation !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        dismissReceipt();
                    }
                }}
                title="Konfirmasi"
                description={receiptConfirmation?.message}
                confirmLabel="Cetak kuitansi"
                onConfirm={confirmReceipt}
            />
        </>
    );
}

export { Toaster };
