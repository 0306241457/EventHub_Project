// @vitest-environment jsdom

import { cleanup, render, screen } from '@testing-library/react';
import { MemoryRouter, Route, Routes } from 'react-router-dom';
import { afterEach, expect, it, vi } from 'vitest';
import { api } from '../../api/client';
import { AuthProvider, RequireRole } from './AuthProvider';

vi.mock('../../api/client', () => ({ api: vi.fn() }));

afterEach(() => {
  cleanup();
  vi.resetAllMocks();
});

function protectedPage() {
  return render(
    <MemoryRouter initialEntries={['/private']}>
      <AuthProvider>
        <Routes>
          <Route
            path="/private"
            element={
              <RequireRole roles={['organizer']}>
                <p>Nội dung riêng tư</p>
              </RequireRole>
            }
          />
          <Route path="/login" element={<h1>Đăng nhập</h1>} />
        </Routes>
      </AuthProvider>
    </MemoryRouter>,
  );
}

it('waits for the session and redirects a guest to sign in', async () => {
  api.mockRejectedValueOnce(new Error('Unauthorized'));
  protectedPage();

  expect(screen.getByRole('status').textContent).toContain(
    'Đang tải phiên đăng nhập',
  );
  expect(
    await screen.findByRole('heading', { name: 'Đăng nhập' }),
  ).toBeTruthy();
  expect(screen.queryByText('Nội dung riêng tư')).toBeNull();
});

it('shows a permission error to a signed-in user with the wrong role', async () => {
  api.mockResolvedValueOnce({ data: { id: 1, role: 'participant' } });
  protectedPage();

  expect((await screen.findByRole('alert')).textContent).toContain(
    'không có quyền',
  );
  expect(screen.queryByText('Nội dung riêng tư')).toBeNull();
});
