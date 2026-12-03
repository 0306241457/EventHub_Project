import { useState } from 'react';
import { CalendarDays, CirclePlus } from 'lucide-react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { api, errorMessage } from '../../api/client';
import { Feedback, Pagination } from '../../components/Feedback';
import SearchForm from '../../components/SearchForm';
import { useApi } from '../../hooks/useApi';
import {
  eventStatus,
  formatDate,
  toLocalInput,
  toUtc,
} from '../../utils/format';
import { useAuth } from '../auth/AuthProvider';

export function OrganizerEventsPage() {
  const [page, setPage] = useState(1);
  const [query, setQuery] = useState('');
  const result = useApi(
    '/organizer/events?' + new URLSearchParams({ page, q: query }),
  );

  return (
    <section className="stack">
      <div className="section-heading">
        <div>
          <h1>Quản lý sự kiện</h1>
          <p className="muted">Công bố sự kiện và điều phối người tham dự.</p>
        </div>
        <Link className="button primary" to="/organizer/events/new">
          <CirclePlus size={18} /> Tạo sự kiện
        </Link>
      </div>
      <SearchForm
        onSearch={(value) => {
          setQuery(value);
          setPage(1);
        }}
      />
      <Feedback
        loading={result.loading}
        error={result.error}
        empty={result.data?.length === 0 ? 'Chưa có sự kiện.' : ''}
      >
        <div className="stack">
          {result.data?.map((event) => (
            <OrganizerEventRow key={event.id} event={event} />
          ))}
        </div>
      </Feedback>
      <Pagination meta={result.meta} onPage={setPage} />
    </section>
  );
}

function OrganizerEventRow({ event }) {
  const base = '/organizer/events/' + event.id;
  return (
    <article className="panel list-row">
      <div className="stack compact">
        <div className="actions">
          <h3>{event.title}</h3>
          <span className={'badge ' + event.status}>
            {eventStatus[event.status]}
          </span>
        </div>
        <p className="event-location">
          <CalendarDays size={16} /> {formatDate(event.starts_at)} ·{' '}
          {event.location}
        </p>
      </div>
      <div className="actions">
        <Link className="button secondary small" to={base + '/edit'}>
          Chi tiết
        </Link>
        <Link className="button secondary small" to={base + '/checkin'}>
          Check-in
        </Link>
        <Link className="button secondary small" to={base + '/dashboard'}>
          Thống kê
        </Link>
        <Link className="button secondary small" to={base + '/survey'}>
          Khảo sát
        </Link>
      </div>
    </article>
  );
}

const dateFields = {
  starts_at: 'Giờ bắt đầu',
  ends_at: 'Giờ kết thúc',
  registration_deadline: 'Hạn đăng ký',
  checkin_opens_at: 'Giờ mở check-in',
};

export function EventFormPage({ create = false }) {
  const { id } = useParams();
  const { user } = useAuth();
  const result = useApi(create ? null : '/events/' + id);
  return (
    <section className="stack narrow">
      <Link to="/organizer/events" className="breadcrumb">
        Quản lý sự kiện
      </Link>
      <h1>{create ? 'Tạo sự kiện' : 'Chi tiết sự kiện'}</h1>
      {create ? (
        <EventForm />
      ) : (
        <Feedback loading={result.loading} error={result.error}>
          {result.data &&
            (user.role === 'admin' || user.id === result.data.organizer_id ? (
              <EventForm key={id} initial={result.data} />
            ) : (
              <p className="notice danger" role="alert">
                Bạn không có quyền quản lý sự kiện này.
              </p>
            ))}
        </Feedback>
      )}
    </section>
  );
}

function EventForm({ initial }) {
  const [event, setEvent] = useState(initial);
  const [busy, setBusy] = useState(false);
  const [notice, setNotice] = useState('');
  const [error, setError] = useState('');
  const navigate = useNavigate();
  const editable =
    !event ||
    (['draft', 'published'].includes(event.status) &&
      (event.status === 'draft' || Date.now() < Date.parse(event.ends_at)));

  async function perform(action, form) {
    const endpoint = event ? '/events/' + event.id : '/events';
    if (
      action === 'cancel' &&
      !window.confirm(
        'Hủy sự kiện này? Người tham dự sẽ thấy trạng thái hủy trên vé.',
      )
    )
      return;
    setError('');
    setNotice('');
    setBusy(true);
    try {
      if (action === 'save') {
        const data = Object.fromEntries(new FormData(form));
        for (const field of Object.keys(dateFields))
          data[field] = toUtc(data[field]);
        data.capacity = Number(data.capacity);
        const response = await api(event ? 'patch' : 'post', endpoint, {
          data,
        });
        setEvent(response.data);
        if (!event)
          navigate('/organizer/events/' + response.data.id + '/edit', {
            replace: true,
          });
      } else {
        const response = await api('post', endpoint + '/' + action);
        setEvent(response.data);
      }
      setNotice(
        {
          save: 'Đã lưu sự kiện.',
          publish: 'Đã công bố sự kiện.',
          cancel: 'Đã hủy sự kiện.',
        }[action],
      );
    } catch (cause) {
      setError(errorMessage(cause));
    } finally {
      setBusy(false);
    }
  }

  return (
    <div className="panel stack">
      {event && (
        <div className="actions">
          <span className={'badge ' + event.status}>
            {eventStatus[event.status]}
          </span>
          {['published', 'completed'].includes(event.status) && (
            <Link className="breadcrumb" to={'/events/' + event.id}>
              Xem trang sự kiện
            </Link>
          )}
        </div>
      )}
      <p className="muted">Thời gian theo giờ Việt Nam (UTC+7).</p>
      <form
        className="stack"
        onSubmit={(submit) => {
          submit.preventDefault();
          perform('save', submit.currentTarget);
        }}
      >
        <fieldset className="stack" disabled={!editable || busy}>
          <label>
            Tên sự kiện
            <input
              name="title"
              defaultValue={event?.title}
              maxLength={180}
              required
            />
          </label>
          <label>
            Mô tả
            <textarea
              name="description"
              defaultValue={event?.description}
              maxLength={15000}
              required
            />
          </label>
          <div className="field-grid">
            <label>
              Địa điểm
              <input
                name="location"
                defaultValue={event?.location}
                maxLength={255}
                required
              />
            </label>
            <label>
              Sức chứa
              <input
                name="capacity"
                type="number"
                step="1"
                min="1"
                defaultValue={event?.capacity}
                required
              />
            </label>
          </div>
          <div className="field-grid">
            {Object.entries(dateFields).map(([name, label]) => (
              <label key={name}>
                {label}
                <input
                  name={name}
                  type="datetime-local"
                  defaultValue={toLocalInput(event?.[name])}
                  required
                />
              </label>
            ))}
          </div>
        </fieldset>
        {error && (
          <p className="notice danger" role="alert">
            {error}
          </p>
        )}
        {notice && (
          <p className="notice success" role="status">
            {notice}
          </p>
        )}
        {editable && (
          <div className="actions">
            <button className="button primary" disabled={busy}>
              {busy ? 'Đang xử lý…' : 'Lưu sự kiện'}
            </button>
            {event?.status === 'draft' && (
              <button
                type="button"
                className="button secondary"
                disabled={busy}
                onClick={() => perform('publish')}
              >
                Công bố
              </button>
            )}
            {event && (
              <button
                type="button"
                className="button danger-button"
                disabled={busy}
                onClick={() => perform('cancel')}
              >
                Hủy sự kiện
              </button>
            )}
          </div>
        )}
      </form>
    </div>
  );
}
