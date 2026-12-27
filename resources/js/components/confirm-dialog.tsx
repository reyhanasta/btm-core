import { useState, type ReactNode } from 'react';
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@/components/ui/alert-dialog';

type ConfirmDialogProps = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    title: string;
    description?: ReactNode;
    confirmLabel?: string;
    cancelLabel?: string;
    confirmVariant?: 'default' | 'destructive';
    onConfirm: () => void;
};

type ConfirmDialogContent = {
    title: string;
    description?: ReactNode;
    confirmLabel: string;
    cancelLabel: string;
    confirmVariant: 'default' | 'destructive';
};

export default function ConfirmDialog({
    open,
    onOpenChange,
    title,
    description,
    confirmLabel = 'Ya',
    cancelLabel = 'Batal',
    confirmVariant = 'default',
    onConfirm,
}: ConfirmDialogProps) {
    const current: ConfirmDialogContent = {
        title,
        description,
        confirmLabel,
        cancelLabel,
        confirmVariant,
    };
    const [snapshot, setSnapshot] = useState(current);

    if (
        open &&
        (snapshot.title !== title ||
            snapshot.description !== description ||
            snapshot.confirmLabel !== confirmLabel ||
            snapshot.cancelLabel !== cancelLabel ||
            snapshot.confirmVariant !== confirmVariant)
    ) {
        setSnapshot(current);
    }

    const content = open ? current : snapshot;

    return (
        <AlertDialog open={open} onOpenChange={onOpenChange}>
            <AlertDialogContent size="sm">
                <AlertDialogHeader>
                    <AlertDialogTitle>{content.title}</AlertDialogTitle>
                    {content.description ? (
                        <AlertDialogDescription>
                            {content.description}
                        </AlertDialogDescription>
                    ) : null}
                </AlertDialogHeader>
                <AlertDialogFooter>
                    <AlertDialogCancel>{content.cancelLabel}</AlertDialogCancel>
                    <AlertDialogAction
                        variant={content.confirmVariant}
                        onClick={onConfirm}
                    >
                        {content.confirmLabel}
                    </AlertDialogAction>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>
    );
}
