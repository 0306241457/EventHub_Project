import { useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { Ticket } from 'lucide-react';
import { api, errorMessage } from '../../api/client';
import { useAuth } from '../auth/AuthProvider';

export default function RegisterForEvent({ event }) {
  const { user, loading } = useAuth();
  const navigate = useNavigate();
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');
  const [duplicate, setDuplicate] = useState(false);

  async function reserve() {
    setBusy(true);
    setError('');
    try {
      const response = await api(
        'post',
        '/events/' + event.id + '/registrations',
      );
      navigate('/my-tickets/' + response.data.id);
    } catch (cause) {
      setError(errorMessage(cause));
      setDuplicate(cause.response?.data?.code === 'ALREADY_REGISTERED');
    } finally {
      setBusy(false);
    }
  }

  if (loading) return <p className="muted">Đang kiểm tra phiên đăng nhập…</p>;
  if (event.status === 'cancelled')
    return <p className="notice danger">Sự kiện đã bị hủy.</p>;
  if (!event.registration_open)
    return <p className="notice">Đã đóng đăng ký.</p>;
  if (event.available_spots === 0)
    return <p className="notice">Sự kiện đã hết chỗ.</p>;
  if (!user)
    return (
      <Link
        to="/login"
        className="button primary"
        state={{ from: '/events/' + event.id }}
      >
        Đăng nhập để đăng ký
      </Link>
    );
  if (user.role !== 'participant') return null;

  return (
    <div className="stack compact">
      <p className="muted">
        {event.available_spots} / {event.capacity} chỗ còn lại
      </p>
      {error && (
        <p className="notice danger" role="alert">
          {error}
        </p>
      )}
      {duplicate ? (
        <Link className="button secondary" to="/my-tickets">
          Xem vé của tôi
        </Link>
      ) : (
        <button className="button primary" onClick={reserve} disabled={busy}>
          <Ticket size={18} /> {busy ? 'Đang giữ chỗ…' : 'Đăng ký miễn phí'}
        </button>
      )}
    </div>
  );
}
