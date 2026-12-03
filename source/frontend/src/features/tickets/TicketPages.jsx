import { useEffect, useState } from 'react';
import { CalendarDays, Mail, MapPin, Ticket } from 'lucide-react';
import { Link, useParams } from 'react-router-dom';
import { api, errorMessage } from '../../api/client';
import { Feedback, Pagination } from '../../components/Feedback';
import { useApi } from '../../hooks/useApi';
import { formatDate, ticketStatus } from '../../utils/format';

function TicketBadge({ ticket }) {
  const cancelled = ticket.event.status === 'cancelled';
  return (
    <span className={'badge ' + (cancelled ? 'cancelled' : ticket.status)}>
      {cancelled ? 'Sự kiện đã hủy' : ticketStatus[ticket.status]}
    </span>
  );
}

export function MyTicketsPage() {
  const [page, setPage] = useState(1);
  const result = useApi('/me/registrations?page=' + page);
  return (
    <section className="stack">
      <div className="page-heading">
        <h1>Vé của tôi</h1>
        <p className="muted">Xem QR, lịch tham dự và trạng thái từng vé.</p>
      </div>
      <Feedback
        loading={result.loading}
        error={result.error}
        empty={result.data?.length === 0 ? 'Bạn chưa đăng ký sự kiện nào.' : ''}
      >
        <div className="stack">
          {result.data?.map((ticket) => (
            <article className="panel list-row" key={ticket.id}>
              <div className="stack compact">
                <div className="actions">
                  <h3>{ticket.event.title}</h3>
                  <TicketBadge ticket={ticket} />
                </div>
                <p className="event-location">
                  <CalendarDays size={16} />{' '}
                  {formatDate(ticket.event.starts_at)} · {ticket.event.location}
                </p>
              </div>
              <Link
                className="button secondary"
                to={'/my-tickets/' + ticket.id}
              >
                <Ticket size={18} /> Xem vé
              </Link>
            </article>
          ))}
        </div>
      </Feedback>
      <Pagination meta={result.meta} onPage={setPage} />
      <Link className="breadcrumb" to="/events">
        Khám phá sự kiện
      </Link>
    </section>
  );
}

function QrImage({ token }) {
  const [qr, setQr] = useState({ image: '', error: false });

  useEffect(() => {
    let active = true;
    import('qrcode')
      .then(({ default: encoder }) =>
        encoder.toDataURL(token, { width: 280, margin: 4 }),
      )
      .then((image) => {
        if (active) setQr({ image, error: false });
      })
      .catch(() => {
        if (active) setQr({ image: '', error: true });
      });
    return () => {
      active = false;
    };
  }, [token]);

  if (qr.error)
    return (
      <p className="notice danger">
        Không tạo được ảnh QR. Bạn có thể dùng mã vé bên dưới.
      </p>
    );
  return qr.image ? (
    <img
      className="ticket-qr"
      src={qr.image}
      alt="Mã QR để check-in"
      width="280"
      height="280"
    />
  ) : (
    <p className="muted">Đang tạo ảnh QR…</p>
  );
}

function TicketDetail({ ticket, reload }) {
  const [pending, setPending] = useState('');
  const [notice, setNotice] = useState(null);
  const { event } = ticket;

  async function perform(action) {
    if (action === 'cancel' && !window.confirm('Hủy vé tham dự sự kiện này?'))
      return;
    setPending(action);
    setNotice(null);
    try {
      await api('post', '/me/registrations/' + ticket.id + '/' + action);
      if (action === 'cancel') reload();
      else
        setNotice({
          message: 'Email xác nhận đã được đưa vào hàng đợi.',
          kind: 'success',
        });
    } catch (cause) {
      setNotice({ message: errorMessage(cause), kind: 'danger' });
    } finally {
      setPending('');
    }
  }

  return (
    <article className="panel ticket-detail">
      <div className="stack">
        <TicketBadge ticket={ticket} />
        <h1>{event.title}</h1>
        <p className="event-location">
          <CalendarDays size={18} /> {formatDate(event.starts_at)}
        </p>
        <p className="event-location">
          <MapPin size={18} /> {event.location}
        </p>
        {event.status === 'cancelled' && (
          <p className="notice danger">
            Ban tổ chức đã hủy sự kiện này. Vé được giữ lại trong lịch sử.
          </p>
        )}
        {ticket.checked_in_at && (
          <p>Đã check-in lúc {formatDate(ticket.checked_in_at)}.</p>
        )}
        <div className="actions">
          {ticket.token && (
            <button
              className="button secondary"
              disabled={Boolean(pending)}
              onClick={() => perform('resend-email')}
            >
              <Mail size={17} />{' '}
              {pending === 'resend-email' ? 'Đang yêu cầu…' : 'Gửi lại email'}
            </button>
          )}
          {ticket.status === 'confirmed' &&
            Date.now() < Date.parse(event.starts_at) && (
              <button
                className="button secondary"
                disabled={Boolean(pending)}
                onClick={() => perform('cancel')}
              >
                {pending === 'cancel' ? 'Đang hủy…' : 'Hủy vé'}
              </button>
            )}
          {ticket.status === 'checked_in' &&
            event.status !== 'cancelled' &&
            Date.now() > Date.parse(event.ends_at) && (
              <Link
                className="button primary"
                to={'/events/' + event.id + '/survey'}
              >
                Mở khảo sát
              </Link>
            )}
        </div>
        {notice && (
          <p
            className={'notice ' + notice.kind}
            role={notice.kind === 'danger' ? 'alert' : 'status'}
          >
            {notice.message}
          </p>
        )}
      </div>
      {ticket.token && (
        <aside className="ticket-code stack">
          <h2>Mã QR check-in</h2>
          <QrImage key={ticket.token} token={ticket.token} />
          <p className="muted">Mã nhập tay</p>
          <code>{ticket.token}</code>
        </aside>
      )}
    </article>
  );
}

export function TicketPage() {
  const { id } = useParams();
  const result = useApi('/me/registrations/' + id + '/ticket');
  return (
    <section className="stack">
      <Link className="breadcrumb" to="/my-tickets">
        Vé của tôi
      </Link>
      <Feedback loading={result.loading} error={result.error}>
        {result.data && (
          <TicketDetail key={id} ticket={result.data} reload={result.reload} />
        )}
      </Feedback>
    </section>
  );
}
