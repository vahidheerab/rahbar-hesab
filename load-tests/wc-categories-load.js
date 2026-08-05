import http from 'k6/http';
import { check, sleep } from 'k6';

const baseUrl = (__ENV.BASE_URL || '').replace(/\/$/, '');
const consumerKey = __ENV.WC_CK;
const consumerSecret = __ENV.WC_CS;
const profile = __ENV.PROFILE || 'smoke';
const capacityVus = Number.parseInt(__ENV.VUS || '5', 10);
const capacityDuration = __ENV.DURATION || '2m';

if (!baseUrl || !consumerKey || !consumerSecret) {
  throw new Error('BASE_URL, WC_CK and WC_CS are required');
}

const profiles = {
  smoke: {
    executor: 'shared-iterations',
    vus: 1,
    iterations: 5,
    maxDuration: '1m',
  },
  capacity: {
    executor: 'constant-vus',
    vus: capacityVus,
    duration: capacityDuration,
  },
  burst: {
    executor: 'per-vu-iterations',
    vus: capacityVus,
    iterations: 1,
    maxDuration: '30s',
  },
  load: {
    executor: 'ramping-vus',
    startVUs: 0,
    stages: [
      { duration: '30s', target: 5 },
      { duration: '1m', target: 5 },
      { duration: '30s', target: 10 },
      { duration: '1m', target: 10 },
      { duration: '30s', target: 25 },
      { duration: '2m', target: 25 },
      { duration: '30s', target: 0 },
    ],
    gracefulRampDown: '15s',
  },
  stress: {
    executor: 'ramping-vus',
    startVUs: 0,
    stages: [
      { duration: '30s', target: 25 },
      { duration: '1m', target: 25 },
      { duration: '30s', target: 50 },
      { duration: '2m', target: 50 },
      { duration: '30s', target: 0 },
    ],
    gracefulRampDown: '15s',
  },
};

if (!profiles[profile]) {
  throw new Error('PROFILE must be smoke, burst, capacity, load or stress');
}

if (
  (profile === 'burst' || profile === 'capacity') &&
  (!Number.isInteger(capacityVus) || capacityVus < 1)
) {
  throw new Error('VUS must be a positive integer');
}

export const options = {
  scenarios: {
    categories_load: profiles[profile],
  },
  thresholds: {
    http_req_failed: [
      'rate<0.01',
    ],
    http_req_duration: [
      'p(95)<1000',
      'p(99)<2000',
    ],
    checks: ['rate>0.99'],
  },
};

export default function () {
  const url =
    `${baseUrl}/wp-json/wc/v3/products/categories` +
    `?consumer_key=${encodeURIComponent(consumerKey)}` +
    `&consumer_secret=${encodeURIComponent(consumerSecret)}` +
    '&per_page=100';

  const response = http.get(
    url,
    {
      headers: {
        Accept: 'application/json',
      },
      tags: {
        endpoint: 'product_categories',
      },
      timeout: '10s',
    }
  );

  check(response, {
    'status is 200': (r) => r.status === 200,
    'response is JSON': (r) =>
      String(r.headers['Content-Type'] || '').includes('application/json'),
    'body is an array': (r) => {
      try {
        return Array.isArray(r.json());
      } catch (_) {
        return false;
      }
    },
  });

  sleep(1);
}
