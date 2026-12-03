import { useState } from 'react';
import { Link, NavLink, Outlet, useNavigate } from 'react-router-dom';
import { CalendarDays, Menu, Ticket, X } from 'lucide-react';
import { useAuth } from '../features/auth/AuthProvider';
import { errorMessage } from '../api/client';

export default function SiteLayout() {
  const { user, signOut } = useAuth();
  const [expanded, setExpanded] = useState(false);
  const [error, setError] = useState('');
  const [busy, setBusy] = useState(false);
  const navigate = useNavigate();

  async function logout() {
    setBusy(true);
    setError('');
    try {
      await signOut();
      setExpanded(false);
      navigate('/');
    } catch (cause) {
      setError(errorMessage(cause));
    } finally {
      setBusy(false);
    }
  }

  const close = () => setExpanded(false);
  return (
    <>
      <header className="site-header">
        <div className="container nav-shell">
          <Link className="brand" to="/" onClick={close}>
            <span className="brand-mark">
              <Ticket size={22} />
            </span>
            Event<span>Hub</span>
          </Link>
          <button
            className="icon-button nav-toggle"
            aria-label={expanded ? 'Đóng menu' : 'Mở menu'}
            aria-expanded={expanded}
            aria-controls="site-navigation"
            onClick={() => setExpanded(!expanded)}
          >
            {expanded ? <X /> : <Menu />}
          </button>
          <nav
            id="site-navigation"
            aria-label="Điều hướng chính"
            className={expanded ? 'site-nav expanded' : 'site-nav'}
          >
            <NavLink to="/events" onClick={close}>
              Khám phá
            </NavLink>
            {(!user || user.role === 'participant') && (
              <NavLink to="/my-tickets" onClick={close}>
                Vé của tôi
              </NavLink>
            )}
            {user && ['organizer', 'admin'].includes(user.role) && (
              <NavLink to="/organizer/events" onClick={close}>
                Ban tổ chức
              </NavLink>
            )}
            {user?.role === 'admin' && (
              <NavLink to="/admin/users" onClick={close}>
                Quản trị
              </NavLink>
            )}
            <div className="nav-account">
              {user ? (
                <>
                  <span className="account-name">{user.name}</span>
                  <button
                    className="button secondary small"
                    onClick={logout}
                    disabled={busy}
                  >
                    Đăng xuất
                  </button>
                </>
              ) : (
                <>
                  <Link
                    className="button text small"
                    to="/login"
                    onClick={close}
                  >
                    Đăng nhập
                  </Link>
                  <Link
                    className="button primary small"
                    to="/register"
                    onClick={close}
                  >
                    Đăng ký
                  </Link>
                </>
              )}
            </div>
          </nav>
        </div>
      </header>
      {error && (
        <p className="container notice danger" role="alert">
          {error}
        </p>
      )}
      <main className="container site-main">
        <Outlet />
      </main>
      <footer className="site-footer">
        <div className="container">
          <Link className="brand" to="/">
            <span className="brand-mark">
              <Ticket size={20} />
            </span>
            Event<span>Hub</span>
          </Link>
          <Link to="/events">
            <CalendarDays size={17} /> Khám phá sự kiện
          </Link>
        </div>
      </footer>
    </>
  );
}
