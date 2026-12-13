const pendingGets = new Map<string, Promise<unknown>>();

// Share only concurrent GETs. Never retain settled responses or sensitive portal data.
export function coalescePortalGet<T>(
    key: string,
    fetcher: () => Promise<T>,
): Promise<T> {
    const pending = pendingGets.get(key);
    if (pending) return pending as Promise<T>;

    const request = fetcher().finally(() => {
        if (pendingGets.get(key) === request) pendingGets.delete(key);
    });
    pendingGets.set(key, request);
    return request;
}

export function clearPortalGets(): void {
    pendingGets.clear();
}
