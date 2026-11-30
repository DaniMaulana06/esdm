export const formatNumber = (value: number): string => {
    return new Intl.NumberFormat('id-ID', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 2,
    }).format(value);
};

export const formatDate = (value: string | null | undefined): string => {
    if (!value) {
        return '-';
    }

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return '-';
    }

    return new Intl.DateTimeFormat('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    }).format(date);
};

export const formatRelativeTime = (value: string | null | undefined): string => {
    if (!value) {
        return '-';
    }

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return '-';
    }

    const formatter = new Intl.RelativeTimeFormat('id-ID', { numeric: 'auto' });
    const seconds = Math.round((date.getTime() - Date.now()) / 1000);

    if (Math.abs(seconds) < 60) {
        return formatter.format(seconds, 'second');
    }

    const minutes = Math.round(seconds / 60);

    if (Math.abs(minutes) < 60) {
        return formatter.format(minutes, 'minute');
    }

    const hours = Math.round(minutes / 60);

    if (Math.abs(hours) < 24) {
        return formatter.format(hours, 'hour');
    }

    const days = Math.round(hours / 24);

    if (Math.abs(days) < 7) {
        return formatter.format(days, 'day');
    }

    const weeks = Math.round(days / 7);

    if (Math.abs(weeks) < 4) {
        return formatter.format(weeks, 'week');
    }

    const months = Math.round(days / 30);

    if (Math.abs(months) < 12) {
        return formatter.format(months, 'month');
    }

    return formatter.format(Math.round(days / 365), 'year');
};
