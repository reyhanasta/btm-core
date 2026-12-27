import { router } from '@inertiajs/react';
import { useCallback, useEffect, useState } from 'react';
import { toast } from 'sonner';
import type { FlashReceipt, FlashToast } from '@/types/ui';

export type ReceiptConfirmation = {
    url: string;
    message: string;
};

type FlashToastResult = {
    receiptConfirmation: ReceiptConfirmation | null;
    confirmReceipt: () => void;
    dismissReceipt: () => void;
};

export function useFlashToast(): FlashToastResult {
    const [receiptConfirmation, setReceiptConfirmation] =
        useState<ReceiptConfirmation | null>(null);

    useEffect(() => {
        return router.on('flash', (event) => {
            const flash = (event as CustomEvent).detail?.flash;
            const data = flash?.toast as FlashToast | undefined;
            const receipt = flash?.receipt as FlashReceipt | undefined;

            if (!data) {
                return;
            }

            if (receipt?.id) {
                const url = `/kuitansi/${receipt.modul ?? 'tab'}/${receipt.id}`;

                if (receipt.confirm) {
                    toast[data.type](data.message);
                    setReceiptConfirmation({
                        url,
                        message:
                            receipt.confirmMessage ??
                            'Cetak kuitansi sekarang?',
                    });

                    return;
                }

                toast[data.type](data.message, {
                    action: {
                        label: 'Cetak kuitansi',
                        onClick: () => window.open(url, '_blank', 'noopener'),
                    },
                });

                return;
            }

            toast[data.type](data.message);
        });
    }, []);

    const confirmReceipt = useCallback(() => {
        if (!receiptConfirmation) {
            return;
        }

        window.open(receiptConfirmation.url, '_blank', 'noopener');
        setReceiptConfirmation(null);
    }, [receiptConfirmation]);

    const dismissReceipt = useCallback(() => {
        setReceiptConfirmation(null);
    }, []);

    return { receiptConfirmation, confirmReceipt, dismissReceipt };
}
