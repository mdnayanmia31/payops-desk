export const rails = {
    bkash: 'bKash',
    nagad: 'Nagad',
    sslcommerz: 'SSLCommerz',
    banglaqr: 'BanglaQR',
    npsb: 'NPSB / BEFTN',
    stripe: 'Stripe',
} as const;

export type Source = keyof typeof rails;
export type Period = '24h' | '7d';
export type WebhookFilters = {
    search?: string;
    source?: Source;
    status?: 'failed' | '2xx' | '4xx' | '5xx' | 'invalid';
    period?: Period;
};

export type WebhookEvent = {
    id: number;
    event_uid: string;
    merchant: { id: number; name: string; environment: 'live' | 'sandbox' };
    source: Source;
    event_type: string;
    http_status: number;
    signature_valid: boolean;
    latency_ms: number;
    attempt_count: number;
    amount: string | null;
    failed: boolean;
    received_at: string;
};

export type WebhookDetails = WebhookEvent & {
    endpoint_url: string;
    request_headers: Record<string, string>;
    request_payload: Record<string, unknown>;
    response_body: Record<string, unknown> | unknown[];
    tickets?: { id: number; reference: string; webhook_event_id: number }[];
};
