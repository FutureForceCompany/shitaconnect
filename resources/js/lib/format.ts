const relative = new Intl.RelativeTimeFormat('fr', { numeric: 'auto' });

const steps: [Intl.RelativeTimeFormatUnit, number][] = [
    ['year', 31536000],
    ['month', 2592000],
    ['week', 604800],
    ['day', 86400],
    ['hour', 3600],
    ['minute', 60],
];

/** "il y a 3 heures", "hier"… */
export function timeAgo(iso: string | null | undefined): string {
    if (!iso) {
        return '';
    }

    const seconds = Math.round((new Date(iso).getTime() - Date.now()) / 1000);

    for (const [unit, size] of steps) {
        if (Math.abs(seconds) >= size) {
            return relative.format(Math.round(seconds / size), unit);
        }
    }

    return 'à l’instant';
}

/** "sept. 2019" */
export function monthYear(date: string | null | undefined): string {
    if (!date) {
        return '';
    }

    return new Date(date).toLocaleDateString('fr-FR', {
        month: 'short',
        year: 'numeric',
    });
}

export function longDate(date: string | null | undefined): string {
    if (!date) {
        return '';
    }

    return new Date(date).toLocaleDateString('fr-FR', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
}

/** "sam. 12 déc. · 09:30" */
export function eventDate(iso: string): string {
    const date = new Date(iso);

    return `${date.toLocaleDateString('fr-FR', {
        weekday: 'short',
        day: 'numeric',
        month: 'short',
        year:
            date.getFullYear() === new Date().getFullYear()
                ? undefined
                : 'numeric',
    })} · ${clock(iso)}`;
}

export function clock(iso: string): string {
    return new Date(iso).toLocaleTimeString('fr-FR', {
        hour: '2-digit',
        minute: '2-digit',
    });
}

/** "12 mars 2027" from a plain date (no time-zone shift). */
export function dayDate(date: string): string {
    return new Date(`${date}T12:00:00`).toLocaleDateString('fr-FR', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
}

/** "12 500 MAD" */
export function price(amount: number): string {
    return `${amount.toLocaleString('fr-FR')} MAD`;
}
