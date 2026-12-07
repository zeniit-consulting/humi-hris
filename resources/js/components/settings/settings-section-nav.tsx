export type SettingsSectionItem = {
    id: string;
    label: string;
};

export function SettingsSectionNav({
    items,
}: {
    items: SettingsSectionItem[];
}) {
    return (
        <nav
            aria-label="Menu bagian pengaturan"
            className="flex flex-wrap items-center gap-2 rounded-xl border bg-muted/30 p-2.5"
        >
            {items.map((item, index) => (
                <a
                    key={item.id}
                    href={`#${item.id}`}
                    className="inline-flex items-center gap-1.5 rounded-lg border bg-background px-3 py-1.5 text-xs font-medium text-muted-foreground transition-colors hover:border-primary/40 hover:text-foreground"
                >
                    <span className="inline-flex size-4 items-center justify-center rounded-full bg-primary/10 text-[10px] font-bold text-primary">
                        {index + 1}
                    </span>
                    <span>{item.label}</span>
                </a>
            ))}
        </nav>
    );
}
