export function addDaysToIso(isoDate, days = 1) {
    const base = isoDate ? new Date(`${isoDate}T00:00:00Z`) : new Date();
    if (Number.isNaN(base.getTime())) {
        return '';
    }
    base.setUTCDate(base.getUTCDate() + days);

    return base.toISOString().slice(0, 10);
}

export function formatBaht(value) {
    return Number(value || 0).toLocaleString('th-TH', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
}

export function getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

export function extractErrorMessage(data, fallback = 'ดำเนินการไม่สำเร็จ กรุณาลองใหม่อีกครั้ง') {
    if (data?.errors && typeof data.errors === 'object') {
        const first = Object.values(data.errors).flat()[0];
        if (first) {
            return String(first);
        }
    }

    return data?.message || fallback;
}
