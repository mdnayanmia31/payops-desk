const base: Intl.DateTimeFormatOptions = { timeZone: 'Asia/Dhaka', hourCycle: 'h23' };
const date = new Intl.DateTimeFormat('en-GB', { ...base, month: 'short', day: '2-digit' });
const clock = new Intl.DateTimeFormat('en-GB', { ...base, hour: '2-digit', minute: '2-digit' });
const precise = new Intl.DateTimeFormat('en-GB', {
    ...base,
    year: 'numeric',
    month: 'short',
    day: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
    second: '2-digit',
});

export const shortDate = (value: string) => date.format(new Date(value));
export const shortTime = (value: string) => clock.format(new Date(value));
export const fullTime = (value: string) => precise.format(new Date(value)) + ' (UTC+6)';
