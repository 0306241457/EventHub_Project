import { useState } from 'react';
import { Link, Navigate, useLocation, useNavigate } from 'react-router-dom';
import { Ticket } from 'lucide-react';
import { errorMessage } from '../../api/client';
import { useAuth } from './AuthProvider';

export default function AuthPage({ mode }) {
  const { user, loading, signIn } = useAuth();
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');
  const navigate = useNavigate();
  const location = useLocation();
  const register = mode === 'register';
  const next = location.state?.from || '/events';

  async function submit(event) {
    event.preventDefault();
    setBusy(true);
    setError('');
    try {
      await signIn(mode, Object.fromEntries(new FormData(event.currentTarget)));
      navigate(next, { replace: true });
    } catch (cause) {
      setError(errorMessage(cause));
    } finally {
      setBusy(false);
    }
  }

  if (!loading && user) return <Navigate to={next} replace />;

  return (
    <section className="auth-card panel">
      <div className="brand-mark">
        <Ticket size={22} />
      </div>
      <h1>{register ? 'Tạo tài khoản' : 'Đăng nhập'}</h1>
      <p className="muted">
        {register
          ? 'Đăng ký miễn phí để lưu vé và tham gia sự kiện.'
          : 'Truy cập vé của bạn và các sự kiện đang tham gia.'}
      </p>
      <form className="stack" onSubmit={submit}>
        {register && (
          <label>
            Họ và tên
            <input name="name" autoComplete="name" maxLength={120} required />
          </label>
        )}
        <label>
          Email
          <input name="email" type="email" autoComplete="email" required />
        </label>
        <label>
          Mật khẩu
          <input
            name="password"
            type="password"
            minLength={register ? 8 : undefined}
            maxLength={72}
            autoComplete={register ? 'new-password' : 'current-password'}
            required
          />
        </label>
        {register && (
          <label>
            Xác nhận mật khẩu
            <input
              name="password_confirmation"
              type="password"
              minLength={8}
              maxLength={72}
              autoComplete="new-password"
              required
            />
          </label>
        )}
        {error && (
          <p className="notice danger" role="alert">
            {error}
          </p>
        )}
        <button className="button primary" disabled={busy}>
          {busy ? 'Đang xử lý…' : register ? 'Đăng ký' : 'Đăng nhập'}
        </button>
      </form>
      <p className="muted">
        {register ? 'Đã có tài khoản? ' : 'Chưa có tài khoản? '}
        <Link to={register ? '/login' : '/register'} state={location.state}>
          {register ? 'Đăng nhập' : 'Đăng ký'}
        </Link>
      </p>
    </section>
  );
}
