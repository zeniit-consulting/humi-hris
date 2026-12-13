export function watchDashboardRefresh(
    expiresAtValue: string,
    refresh: (complete: () => void) => void,
): () => void {
    const expiresAt = Date.parse(expiresAtValue);
    if (!Number.isFinite(expiresAt)) return () => {};

    let refreshing = false;
    let disposed = false;
    let timeout: number;
    const refreshIfExpired = () => {
        if (
            disposed ||
            refreshing ||
            document.visibilityState !== 'visible' ||
            Date.now() < expiresAt
        )
            return;
        refreshing = true;
        refresh(() => {
            if (disposed) return;
            refreshing = false;
            // Retry an expired snapshot after a failed response; a new snapshot cleans up this watcher.
            timeout = window.setTimeout(refreshIfExpired, 60_000);
        });
    };
    timeout = window.setTimeout(
        refreshIfExpired,
        Math.max(1000, expiresAt - Date.now() + 500),
    );
    document.addEventListener('visibilitychange', refreshIfExpired);
    return () => {
        disposed = true;
        window.clearTimeout(timeout);
        document.removeEventListener('visibilitychange', refreshIfExpired);
    };
}
