// @vitest-environment jsdom

import {
  cleanup,
  fireEvent,
  render,
  screen,
  waitFor,
} from '@testing-library/react';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { api } from '../../api/client';
import { Scanner } from './CheckInPage';

vi.mock('../../api/client', async (importOriginal) => {
  const original = await importOriginal();
  return { ...original, api: vi.fn() };
});

const { decode, stopScan } = vi.hoisted(() => ({
  decode: vi.fn(),
  stopScan: vi.fn(),
}));

vi.mock('@zxing/browser', () => ({
  BrowserQRCodeReader: class {
    decodeFromStream(...args) {
      return decode(...args);
    }
  },
}));

const event = {
  id: 42,
  checkin_opens_at: '2026-12-03T07:00:00Z',
  ends_at: '2026-12-03T09:00:00Z',
};
const cameraMock = vi.fn();

beforeEach(() => {
  vi.stubGlobal('isSecureContext', true);
  Object.defineProperty(navigator, 'mediaDevices', {
    configurable: true,
    value: { getUserMedia: cameraMock },
  });
});

afterEach(() => {
  cleanup();
  delete navigator.mediaDevices;
  vi.unstubAllGlobals();
  vi.resetAllMocks();
});

describe('Scanner', () => {
  it('keeps manual entry available when camera permission is denied', async () => {
    cameraMock.mockRejectedValue(new DOMException('Denied', 'NotAllowedError'));
    render(<Scanner event={event} />);
    fireEvent.click(screen.getByRole('button', { name: 'Mở camera' }));

    expect((await screen.findByRole('alert')).textContent).toContain(
      'Quyền camera đã bị từ chối',
    );
    expect(
      screen.getByRole('textbox', { name: 'Mã vé nhập tay' }),
    ).toBeTruthy();
    expect(api).not.toHaveBeenCalled();
  });

  it('reports a connection failure without confirming check-in', async () => {
    api.mockRejectedValueOnce(new Error('Offline'));
    render(<Scanner event={event} />);
    fireEvent.change(screen.getByRole('textbox', { name: 'Mã vé nhập tay' }), {
      target: { value: 'test-qr-value' },
    });
    fireEvent.click(screen.getByRole('button', { name: 'Xác minh mã vé' }));

    expect((await screen.findByRole('alert')).textContent).toContain(
      'Không thể kết nối',
    );
    expect(screen.queryByText(/Check-in thành công/)).toBeNull();
  });

  it('confirms check-in only when the API returns success', async () => {
    api.mockResolvedValueOnce({
      data: {
        registration_id: 5,
        status: 'checked_in',
        checked_in_at: '2026-12-03T08:00:00Z',
      },
    });
    render(<Scanner event={event} />);
    fireEvent.change(screen.getByRole('textbox', { name: 'Mã vé nhập tay' }), {
      target: { value: '  test-qr-value  ' },
    });
    fireEvent.click(screen.getByRole('button', { name: 'Xác minh mã vé' }));

    expect((await screen.findByRole('status')).textContent).toContain(
      'Check-in thành công',
    );
    expect(api).toHaveBeenCalledWith('post', '/events/42/check-in', {
      data: { token: 'test-qr-value' },
    });
  });

  it('prefers the rear camera and releases the stream when leaving the screen', async () => {
    const stopTrack = vi.fn();
    const stream = { getTracks: () => [{ stop: stopTrack }] };
    cameraMock.mockResolvedValue(stream);
    decode.mockResolvedValue({ stop: stopScan });

    const view = render(<Scanner event={event} />);
    fireEvent.click(screen.getByRole('button', { name: 'Mở camera' }));
    await waitFor(() =>
      expect(screen.getByRole('button', { name: 'Tắt camera' })).toBeTruthy(),
    );
    expect(cameraMock).toHaveBeenCalledWith({
      video: { facingMode: { ideal: 'environment' } },
      audio: false,
    });
    view.unmount();

    expect(stopScan).toHaveBeenCalled();
    expect(stopTrack).toHaveBeenCalled();
  });
});
