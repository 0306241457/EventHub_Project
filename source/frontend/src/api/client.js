import axios from 'axios';

const baseURL = import.meta.env.VITE_API_BASE_URL || '/api/v1';
const client = axios.create({
  baseURL,
  withCredentials: true,
  withXSRFToken: true,
  headers: { Accept: 'application/json' },
});

let csrfRequest;

export async function api(method, url, options = {}) {
  if (!['get', 'head'].includes(method) && !csrfRequest) {
    csrfRequest = client
      .get('/sanctum/csrf-cookie', {
        baseURL: baseURL.replace(/\/api\/v1\/?$/, ''),
      })
      .finally(() => {
        csrfRequest = undefined;
      });
  }
  if (csrfRequest && !['get', 'head'].includes(method)) await csrfRequest;
  return (await client.request({ method, url, ...options })).data;
}

export function errorMessage(error) {
  const fields = error.response?.data?.errors;
  return (
    (fields && Object.values(fields).flat()[0]) ||
    error.response?.data?.message ||
    'Không thể kết nối. Vui lòng kiểm tra mạng và thử lại.'
  );
}
