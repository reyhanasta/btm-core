import { router } from '@inertiajs/react';
import { useEffect } from 'react';
import { toast } from 'sonner';
import type { FlashReceipt, FlashToast } from '@/types/ui';

export function useFlashToast(): void {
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

                    if (
                        window.confirm(
                            receipt.confirmMessage ??
                                'Cetak kuitansi sekarang?',
                        )
                    ) {
                        window.open(url, '_blank', 'noopener');
                    }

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
}
