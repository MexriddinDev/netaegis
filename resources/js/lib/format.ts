const months = ['yanvar','fevral','mart','aprel','may','iyun','iyul','avgust','sentabr','oktabr','noyabr','dekabr'];
const weekdays = ['yakshanba','dushanba','seshanba','chorshanba','payshanba','juma','shanba'];

export function formatUzDate(date: Date): string {
    return `${date.getDate()}-${months[date.getMonth()]}, ${weekdays[date.getDay()]}`;
}

export function formatRelativeUz(date: Date, now: Date = new Date()): string {
    const difference = date.getTime() - now.getTime();
    const days = Math.floor(Math.abs(difference) / 86400000);
    if (difference >= 0) return days === 0 ? 'Bugun' : `${days} kun qoldi`;
    if (days === 0) {
        const hours = Math.max(1,Math.floor(Math.abs(difference) / 3600000));
        return `${hours} soat oldin`;
    }
    return `${days} kun kechikdi`;
}
