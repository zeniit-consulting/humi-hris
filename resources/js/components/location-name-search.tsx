import { LoaderCircle, MapPin, Search, X } from 'lucide-react';
import { useCallback, useEffect, useRef, useState } from 'react';
import { Input } from '@/components/ui/input';
import { searchLocations } from '@/lib/geocoding';
import type { GeocodeResult } from '@/lib/geocoding';
import { cn } from '@/lib/utils';

type LocationNameSearchProps = {
    onSelect: (result: GeocodeResult) => void;
    placeholder?: string;
    className?: string;
    id?: string;
};

export function LocationNameSearch({
    onSelect,
    placeholder = 'Cari nama tempat, gedung, kantor, atau toko...',
    className,
    id,
}: LocationNameSearchProps) {
    const [query, setQuery] = useState('');
    const [results, setResults] = useState<GeocodeResult[]>([]);
    const [isLoading, setIsLoading] = useState(false);
    const [isOpen, setIsOpen] = useState(false);
    const [hasSearched, setHasSearched] = useState(false);
    const containerRef = useRef<HTMLDivElement>(null);
    const requestSeqRef = useRef(0);
    const debounceRef = useRef<ReturnType<typeof setTimeout> | null>(null);

    const runSearch = useCallback(async (searchText: string) => {
        const trimmed = searchText.trim();
        if (trimmed.length < 2) {
            setResults([]);
            setHasSearched(false);
            setIsLoading(false);
            setIsOpen(false);
            return;
        }

        const seq = ++requestSeqRef.current;
        setIsLoading(true);
        setIsOpen(true);

        try {
            const items = await searchLocations(trimmed, 6);
            if (seq !== requestSeqRef.current) {
                return;
            }
            setResults(items);
            setHasSearched(true);
            setIsOpen(true);
        } catch {
            if (seq !== requestSeqRef.current) {
                return;
            }
            setResults([]);
            setHasSearched(true);
        } finally {
            if (seq === requestSeqRef.current) {
                setIsLoading(false);
            }
        }
    }, []);

    useEffect(() => {
        if (debounceRef.current) {
            clearTimeout(debounceRef.current);
        }

        const trimmed = query.trim();
        if (trimmed.length < 2) {
            setResults([]);
            setHasSearched(false);
            setIsOpen(false);
            setIsLoading(false);
            return;
        }

        debounceRef.current = setTimeout(() => {
            void runSearch(trimmed);
        }, 350);

        return () => {
            if (debounceRef.current) {
                clearTimeout(debounceRef.current);
            }
        };
    }, [query, runSearch]);

    useEffect(() => {
        const handleOutsideClick = (event: MouseEvent) => {
            if (
                containerRef.current &&
                !containerRef.current.contains(event.target as Node)
            ) {
                setIsOpen(false);
            }
        };

        document.addEventListener('mousedown', handleOutsideClick);
        return () => {
            document.removeEventListener('mousedown', handleOutsideClick);
        };
    }, []);

    const handleClear = () => {
        if (debounceRef.current) {
            clearTimeout(debounceRef.current);
        }
        requestSeqRef.current++;
        setQuery('');
        setResults([]);
        setHasSearched(false);
        setIsLoading(false);
        setIsOpen(false);
    };

    const handleSelectResult = (item: GeocodeResult) => {
        onSelect(item);
        setQuery(item.placeName || item.displayName || '');
        setIsOpen(false);
    };

    return (
        <div ref={containerRef} className={cn('relative w-full', className)}>
            <div className="relative">
                <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                <Input
                    id={id}
                    type="text"
                    value={query}
                    placeholder={placeholder}
                    autoComplete="off"
                    onFocus={() => {
                        if (results.length > 0 || hasSearched) {
                            setIsOpen(true);
                        }
                    }}
                    onChange={(event) => {
                        setQuery(event.target.value);
                    }}
                    onKeyDown={(event) => {
                        if (event.key === 'Escape') {
                            setIsOpen(false);
                            return;
                        }
                        if (event.key === 'Enter') {
                            // Never auto-submit the enclosing form when searching a location.
                            event.preventDefault();
                            event.stopPropagation();
                            if (debounceRef.current) {
                                clearTimeout(debounceRef.current);
                            }
                            void runSearch(query);
                        }
                    }}
                    className="pr-16 pl-9 text-xs sm:text-sm"
                />
                <div className="absolute top-1/2 right-2 flex -translate-y-1/2 items-center gap-1">
                    {isLoading ? (
                        <LoaderCircle className="size-4 animate-spin text-muted-foreground" />
                    ) : null}
                    {query.length > 0 ? (
                        <button
                            type="button"
                            onClick={handleClear}
                            aria-label="Hapus pencarian"
                            className="inline-flex size-6 items-center justify-center rounded-md text-muted-foreground hover:bg-muted hover:text-foreground"
                        >
                            <X className="size-3.5" />
                        </button>
                    ) : null}
                </div>
            </div>

            {isOpen ? (
                <div className="absolute z-50 mt-1.5 max-h-64 w-full overflow-y-auto rounded-lg border bg-popover p-1 text-popover-foreground shadow-lg">
                    {isLoading && results.length === 0 ? (
                        <div className="flex items-center gap-2 px-3 py-2.5 text-xs text-muted-foreground">
                            <LoaderCircle className="size-3.5 animate-spin" />
                            Mencari lokasi...
                        </div>
                    ) : results.length > 0 ? (
                        results.map((item, idx) => (
                            <button
                                key={`${item.latitude}-${item.longitude}-${idx}`}
                                type="button"
                                onClick={() => handleSelectResult(item)}
                                className="flex w-full items-start gap-2.5 rounded-md px-2.5 py-2 text-left transition-colors hover:bg-accent hover:text-accent-foreground"
                            >
                                <MapPin className="mt-0.5 size-4 shrink-0 text-primary" />
                                <div className="min-w-0 flex-1">
                                    <p className="truncate text-xs font-semibold text-foreground sm:text-sm">
                                        {item.placeName ||
                                            item.displayName?.split(',')[0] ||
                                            'Lokasi'}
                                    </p>
                                    {item.displayName ? (
                                        <p className="mt-0.5 line-clamp-2 text-[11px] leading-snug text-muted-foreground">
                                            {item.displayName}
                                        </p>
                                    ) : null}
                                    <p className="mt-0.5 font-mono text-[10px] text-muted-foreground">
                                        {item.latitude.toFixed(6)},{' '}
                                        {item.longitude.toFixed(6)}
                                    </p>
                                </div>
                            </button>
                        ))
                    ) : hasSearched ? (
                        <div className="px-3 py-2.5 text-xs text-muted-foreground">
                            Lokasi tidak ditemukan. Coba kata kunci lain.
                        </div>
                    ) : null}
                </div>
            ) : null}
        </div>
    );
}
