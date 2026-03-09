import http from 'k6/http';
import { check } from 'k6';

const baseUrl = __ENV.BASE_URL || 'http://app:8080';
const accountId = __ENV.ACCOUNT_ID || 'acc-100';
const rate = Number(__ENV.RATE || 500);
const duration = __ENV.DURATION || '30s';

export const options = {
  scenarios: {
    tracking_ingest: {
      executor: 'constant-arrival-rate',
      rate: rate,
      timeUnit: '1s',
      duration: duration,
      preAllocatedVUs: Math.max(50, Math.floor(rate / 5)),
      maxVUs: Math.max(200, Math.floor(rate * 2)),
    },
  },
  thresholds: {
    http_req_failed: ['rate<0.01'],
    http_req_duration: ['p(95)<500'],
  },
};

export default function () {
  const now = Date.now();
  const url = `${baseUrl}/${accountId}?data=load-${__VU}-${__ITER}-${now}`;
  const res = http.get(url, { timeout: '5s' });

  check(res, {
    'status is 202': (r) => r.status === 202,
  });
}
