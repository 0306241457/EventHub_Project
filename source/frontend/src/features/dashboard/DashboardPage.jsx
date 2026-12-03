import { lazy, Suspense, useState } from 'react';
import {
  ClipboardList,
  ScanLine,
  Ticket,
  Tickets,
  XCircle,
} from 'lucide-react';
import { Link, useParams } from 'react-router-dom';
import { Feedback, Pagination } from '../../components/Feedback';
import { useApi } from '../../hooks/useApi';
import { formatDate, ticketStatus } from '../../utils/format';

const AttendanceChart = lazy(() => import('./AttendanceChart'));
const number = new Intl.NumberFormat('vi-VN');

function Attendees({ eventId }) {
  const [page, setPage] = useState(1);
  const roster = useApi('/events/' + eventId + '/registrations?page=' + page);
  return (
    <section className="panel stack">
      <h2>Danh sách người tham dự</h2>
      <Feedback
        loading={roster.loading}
        error={roster.error}
        empty={roster.data?.length === 0 ? 'Chưa có lượt đăng ký.' : ''}
      >
        {roster.data && (
          <div className="table-scroll">
            <table>
              <thead>
                <tr>
                  <th>Họ và tên</th>
                  <th>Email</th>
                  <th>Trạng thái</th>
                  <th>Giờ check-in</th>
                </tr>
              </thead>
              <tbody>
                {roster.data.map((ticket) => (
                  <tr key={ticket.id}>
                    <td>{ticket.user.name}</td>
                    <td>{ticket.user.email}</td>
                    <td>
                      <span className={'badge ' + ticket.status}>
                        {ticketStatus[ticket.status]}
                      </span>
                    </td>
                    <td>{formatDate(ticket.checked_in_at)}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </Feedback>
      <Pagination meta={roster.meta} onPage={setPage} />
    </section>
  );
}

export default function DashboardPage() {
  const { id } = useParams();
  const result = useApi('/events/' + id + '/stats');
  const stats = result.data;

  return (
    <section className="stack">
      <Link className="breadcrumb" to="/organizer/events">
        Quản lý sự kiện
      </Link>
      <Feedback loading={result.loading} error={result.error}>
        {stats && (
          <>
            <div className="section-heading">
              <div>
                <h1>Thống kê sự kiện</h1>
                <p className="muted">{stats.event.title}</p>
              </div>
              <div className="actions">
                <Link
                  className="button secondary"
                  to={'/organizer/events/' + id + '/survey'}
                >
                  <ClipboardList size={18} /> Khảo sát
                </Link>
                <Link
                  className="button primary"
                  to={'/organizer/events/' + id + '/checkin'}
                >
                  <ScanLine size={18} /> Check-in
                </Link>
              </div>
            </div>
            <div className="metric-grid">
              {[
                ['Vé hiệu lực', stats.active_registrations, Tickets],
                ['Đã check-in', stats.checked_in, ScanLine],
                ['Chưa check-in', stats.confirmed, Ticket],
                ['Vé đã hủy', stats.cancelled, XCircle],
                ['Phản hồi', stats.survey_responses, ClipboardList],
              ].map(([label, value, Icon]) => (
                <div className="panel metric" key={label}>
                  <Icon size={20} />
                  <strong>{number.format(value)}</strong>
                  <span>{label}</span>
                </div>
              ))}
            </div>
            <section className="panel attendance">
              <div className="stack compact">
                <h2>Tỷ lệ tham dự</h2>
                <strong>{number.format(stats.attendance_rate)}%</strong>
                <p className="muted">
                  {stats.checked_in} vé đã check-in trên{' '}
                  {stats.active_registrations} vé hiệu lực.
                </p>
              </div>
              {stats.active_registrations === 0 ? (
                <p className="status-panel">Chưa có vé hiệu lực.</p>
              ) : (
                <Suspense
                  fallback={
                    <p className="muted" role="status">
                      Đang tải biểu đồ…
                    </p>
                  }
                >
                  <AttendanceChart
                    checkedIn={stats.checked_in}
                    confirmed={stats.confirmed}
                  />
                </Suspense>
              )}
            </section>
            <Attendees key={id} eventId={id} />
          </>
        )}
      </Feedback>
    </section>
  );
}
