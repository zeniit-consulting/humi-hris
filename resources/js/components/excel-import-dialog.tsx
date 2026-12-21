import { useForm } from '@inertiajs/react';
import { Download, Upload } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type Props = {
    title: string;
    description: string;
    triggerLabel: string;
    templateUrl: string;
    exportUrl?: string;
    importUrl: string;
    showOverwriteOption?: boolean;
    overwriteLabel?: string;
};

export function ExcelImportDialog({
    title,
    description,
    triggerLabel,
    templateUrl,
    exportUrl,
    importUrl,
    showOverwriteOption = false,
    overwriteLabel = 'Timpa nilai yang sudah terisi (> 0)',
}: Props) {
    const [open, setOpen] = useState(false);
    const form = useForm<{ file: File | null; overwrite: boolean }>({
        file: null,
        overwrite: false,
    });

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        if (!form.data.file) return;
        form.post(importUrl, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                setOpen(false);
                form.reset();
            },
        });
    };

    const errorMessages = form.errors.file
        ? Array.isArray(form.errors.file)
            ? form.errors.file
            : [form.errors.file]
        : [];

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button size="sm" variant="outline">
                    <Upload className="mr-1.5 size-4" />
                    {triggerLabel}
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{title}</DialogTitle>
                    <DialogDescription>{description}</DialogDescription>
                </DialogHeader>
                <div className="flex flex-wrap gap-2">
                    <Button asChild size="sm" variant="secondary">
                        <a href={templateUrl}>
                            <Download className="mr-1.5 size-3.5" />
                            Unduh Template
                        </a>
                    </Button>
                    {exportUrl && (
                        <Button asChild size="sm" variant="outline">
                            <a href={exportUrl}>
                                <Download className="mr-1.5 size-3.5" />
                                Export Data Saat Ini
                            </a>
                        </Button>
                    )}
                </div>

                <form onSubmit={handleSubmit} className="space-y-4">
                    <div className="space-y-1.5">
                        <Label>File Excel (.xlsx / .xls / .csv)</Label>
                        <Input
                            type="file"
                            accept=".xlsx,.xls,.csv"
                            onChange={(e) => form.setData('file', e.target.files?.[0] ?? null)}
                            required
                        />
                    </div>

                    {showOverwriteOption && (
                        <label className="flex cursor-pointer items-center gap-2 text-xs">
                            <Checkbox
                                checked={form.data.overwrite}
                                onCheckedChange={(checked) => form.setData('overwrite', checked === true)}
                            />
                            <span>{overwriteLabel}</span>
                        </label>
                    )}

                    {errorMessages.length > 0 && (
                        <div className="max-h-36 space-y-1 overflow-y-auto rounded-md border border-destructive/40 bg-destructive/5 p-2.5 text-xs text-destructive">
                            {errorMessages.map((msg, idx) => (
                                <p key={idx}>{msg}</p>
                            ))}
                        </div>
                    )}

                    <div className="flex justify-end gap-2">
                        <Button type="button" variant="outline" onClick={() => setOpen(false)}>
                            Batal
                        </Button>
                        <Button type="submit" disabled={form.processing || !form.data.file}>
                            {form.processing ? 'Mengimpor...' : 'Import'}
                        </Button>
                    </div>
                </form>
            </DialogContent>
        </Dialog>
    );
}
