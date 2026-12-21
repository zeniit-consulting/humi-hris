import { Head, useForm } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Textarea } from '@/components/ui/textarea';
import { notifyPortal } from './lib';
import { PortalShell } from './shell';

type Item = {
    id: number;
    title: string;
    assigned_role: string | null;
    is_required: boolean;
    is_completed: boolean;
    phase: string;
    employee_action_required: boolean;
    employee_is_completed: boolean;
    employee_notes: string | null;
};
type Checklist = {
    id: number;
    status: string;
    employee_submitted_at: string | null;
    employee_submission_notes: string | null;
    hr_verified_at: string | null;
    hr_review_notes: string | null;
    items: Item[];
};
const links = {
    attendance: '/portal/attendance',
    leaves: '/portal/leaves',
    overtimes: '/portal/overtimes',
    payroll: '/portal/payroll',
};
const statuses: Record<string, string> = {
    in_progress: 'Belum dikirim',
    revision: 'Perlu revisi',
    awaiting_hr: 'Menunggu verifikasi HR',
    verified: 'Terverifikasi — siap offboarding',
    completed: 'Selesai',
};

export default function ExitChecklist({
    checklist,
}: {
    checklist: Checklist | null;
}) {
    const assigned =
        checklist?.items.filter(
            (item) =>
                item.phase === 'before_offboarding' &&
                item.employee_action_required,
        ) ?? [];
    const form = useForm({
        submit: false,
        notes: checklist?.employee_submission_notes ?? '',
        items: assigned.map((item) => ({
            id: item.id,
            is_completed: item.employee_is_completed,
            notes: item.employee_notes ?? '',
        })),
    });
    const locked = !!(
        checklist?.employee_submitted_at || checklist?.hr_verified_at
    );
    function save(submit: boolean) {
        if (!checklist) return;
        form.transform((data) => ({ ...data, submit })).post(
            `/portal/exit-checklist/${checklist.id}`,
            { preserveScroll: true, onSuccess: () => notifyPortal('success', submit ? 'Exit checklist dikirim ke HR.' : 'Draft disimpan.') },
        );
    }
    return (
        <PortalShell
            title="Exit Checklist"
            eyebrow="HSS"
            active="profile"
            links={links}
        >
            <Head title="Exit Checklist" />
            <main className="mx-auto w-full max-w-2xl space-y-5 px-4 py-6">
                <header>
                    <h1 className="text-xl font-semibold">Exit Checklist</h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Selesaikan tugas dari HR, lalu kirim untuk diperiksa
                        sebelum proses keluar.
                    </p>
                </header>
                {!checklist ? (
                    <p className="rounded-lg border p-5 text-sm">
                        HR belum menetapkan exit checklist untuk Anda.
                    </p>
                ) : (
                    <>
                        <div className="rounded-lg border bg-muted/30 p-4 text-sm">
                            <p className="font-medium">
                                {statuses[checklist.status] ?? checklist.status}
                            </p>
                            {checklist.hr_review_notes && (
                                <p className="mt-2 whitespace-pre-wrap">
                                    Catatan HR: {checklist.hr_review_notes}
                                </p>
                            )}
                        </div>
                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                save(true);
                            }}
                            className="space-y-4"
                        >
                            <h2 className="font-semibold">Tugas Anda</h2>
                            {assigned.length === 0 && (
                                <p className="text-sm text-muted-foreground">
                                    Tidak ada tugas centang yang ditugaskan
                                    kepada Anda. Kirim form untuk konfirmasi
                                    kepada HR.
                                </p>
                            )}
                            {assigned.map((item, index) => (
                                <section
                                    key={item.id}
                                    className="space-y-3 rounded-lg border p-4"
                                >
                                    <label className="flex items-start gap-3 text-sm">
                                        <input
                                            type="checkbox"
                                            className="mt-1 size-4 accent-primary"
                                            disabled={locked || form.processing}
                                            checked={
                                                form.data.items[index]
                                                    ?.is_completed ?? false
                                            }
                                            onChange={(e) =>
                                                form.setData(
                                                    'items',
                                                    form.data.items.map(
                                                        (answer) =>
                                                            answer.id ===
                                                            item.id
                                                                ? {
                                                                      ...answer,
                                                                      is_completed:
                                                                          e
                                                                              .target
                                                                              .checked,
                                                                  }
                                                                : answer,
                                                    ),
                                                )
                                            }
                                        />
                                        <span>
                                            <span className="font-medium">
                                                {item.title}
                                                {item.is_required ? ' *' : ''}
                                            </span>
                                            <span className="mt-1 block text-xs text-muted-foreground">
                                                {item.is_completed
                                                    ? 'Telah diverifikasi HR / sistem'
                                                    : 'Akan diperiksa HR setelah dikirim'}
                                            </span>
                                        </span>
                                    </label>
                                    <label className="block space-y-1 text-sm">
                                        <span>Catatan untuk {item.title}</span>
                                        <Textarea
                                            maxLength={2000}
                                            disabled={locked || form.processing}
                                            value={
                                                form.data.items[index]?.notes ??
                                                ''
                                            }
                                            onChange={(e) =>
                                                form.setData(
                                                    'items',
                                                    form.data.items.map(
                                                        (answer) =>
                                                            answer.id ===
                                                            item.id
                                                                ? {
                                                                      ...answer,
                                                                      notes: e
                                                                          .target
                                                                          .value,
                                                                  }
                                                                : answer,
                                                    ),
                                                )
                                            }
                                        />
                                    </label>
                                </section>
                            ))}
                            <label className="block space-y-2 text-sm">
                                <span>Catatan tambahan</span>
                                <Textarea
                                    maxLength={2000}
                                    disabled={locked || form.processing}
                                    value={form.data.notes}
                                    onChange={(e) =>
                                        form.setData('notes', e.target.value)
                                    }
                                />
                            </label>
                            {Object.values(form.errors).length > 0 && (
                                <div
                                    role="alert"
                                    className="space-y-1 text-sm text-destructive"
                                >
                                    {Object.entries(form.errors).map(
                                        ([key, value]) => (
                                            <p key={key}>{value}</p>
                                        ),
                                    )}
                                </div>
                            )}
                            {!locked && (
                                <div className="flex flex-wrap gap-2">
                                    <Button
                                        type="button"
                                        variant="outline"
                                        disabled={form.processing}
                                        onClick={() => save(false)}
                                    >
                                        Simpan draft
                                    </Button>
                                    <Button
                                        type="submit"
                                        disabled={form.processing}
                                    >
                                        Kirim ke HR
                                    </Button>
                                </div>
                            )}
                        </form>
                        <section className="space-y-3 border-t pt-5">
                            <h2 className="font-semibold">
                                Tugas HR dan tim terkait
                            </h2>
                            {checklist.items
                                .filter(
                                    (item) =>
                                        !assigned.some(
                                            (assignedItem) =>
                                                assignedItem.id === item.id,
                                        ),
                                )
                                .map((item) => (
                                    <div
                                        key={item.id}
                                        className="rounded-lg border p-3 text-sm"
                                    >
                                        <p className="font-medium">
                                            {item.title}
                                        </p>
                                        <p className="mt-1 text-xs text-muted-foreground">
                                            {item.phase === 'after_offboarding'
                                                ? 'Setelah offboarding'
                                                : 'Sebelum offboarding'}{' '}
                                            · {item.assigned_role ?? 'HR'} ·{' '}
                                            {item.is_completed
                                                ? 'Selesai'
                                                : 'Belum selesai'}
                                        </p>
                                    </div>
                                ))}
                        </section>
                    </>
                )}
            </main>
        </PortalShell>
    );
}
