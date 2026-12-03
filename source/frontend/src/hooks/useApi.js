import { useEffect, useState } from 'react';
import { api, errorMessage } from '../api/client';

export function useApi(url) {
  const [state, setState] = useState({
    url,
    data: null,
    meta: null,
    error: '',
    loading: true,
  });
  const [revision, setRevision] = useState(0);

  useEffect(() => {
    const controller = new AbortController();
    if (!url) {
      setState({ url, data: null, meta: null, error: '', loading: false });
      return () => controller.abort();
    }
    setState({ url, data: null, meta: null, error: '', loading: true });
    api('get', url, { signal: controller.signal })
      .then(({ data, meta }) => {
        if (!controller.signal.aborted)
          setState({ url, data, meta, error: '', loading: false });
      })
      .catch((error) => {
        if (!controller.signal.aborted)
          setState({
            url,
            data: null,
            meta: null,
            status: error.response?.status,
            error: errorMessage(error),
            loading: false,
          });
      });
    return () => controller.abort();
  }, [url, revision]);

  const current =
    state.url === url
      ? state
      : { data: null, meta: null, error: '', loading: Boolean(url) };
  return { ...current, reload: () => setRevision((value) => value + 1) };
}
