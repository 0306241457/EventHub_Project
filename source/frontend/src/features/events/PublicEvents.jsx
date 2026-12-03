import { CalendarDays, MapPin, Search, Ticket } from 'lucide-react';
import {
  Link,
  useNavigate,
  useParams,
  useSearchParams,
} from 'react-router-dom';
import { Feedback, Pagination } from '../../components/Feedback';
import SearchForm from '../../components/SearchForm';
import { useApi } from '../../hooks/useApi';
import {
  eventImage,
  eventStatus,
  formatDate,
  formatDay,
} from '../../utils/format';

function EventCard({ event }) {
  return (
    <article className="event-card">
      <Link className="event-cover" to={'/events/' + event.id}>
        <img src={eventImage(event)} alt="" loading="lazy" />
        <span className="badge cover-badge">
          <Ticket size={14} /> Miễn phí
        </span>
      </Link>
      <div className="event-card-body">
        <p className="event-date">
          <CalendarDays size={16} /> {formatDay(event.starts_at)}
        </p>
        <h3>
          <Link to={'/events/' + event.id}>{event.title}</Link>
        </h3>
        <p className="event-location">
          <MapPin size={16} /> {event.location}
        </p>
        <div className="event-card-footer">
          <span className="muted">
            {event.registration_open
              ? event.available_spots + ' chỗ còn lại'
              : 'Đã đóng đăng ký'}
          </span>
          <Link to={'/events/' + event.id}>Xem chi tiết</Link>
        </div>
      </div>
    </article>
  );
}

function EventGrid({ result, empty }) {
  return (
    <Feedback
      loading={result.loading}
      error={result.error}
      empty={result.data?.length === 0 ? empty : ''}
    >
      <div className="event-grid">
        {result.data?.map((event) => (
          <EventCard key={event.id} event={event} />
        ))}
      </div>
    </Feedback>
  );
}

export function HomePage() {
  const featured = useApi('/events?per_page=3');
  const navigate = useNavigate();
  const search = (query) =>
    navigate(
      query ? '/events?' + new URLSearchParams({ q: query }) : '/events',
    );
  return (
    <>
      <section className="hero">
        <div className="hero-copy">
          <p className="hero-label">
            <span /> HỘI THẢO · CÂU LẠC BỘ · CỘNG ĐỒNG
          </p>
          <h1>
            Khám phá sự kiện.
            <br />
            <strong>Kết nối đam mê.</strong>
          </h1>
          <p className="hero-description">
            Tìm hội thảo và hoạt động cộng đồng bạn quan tâm. Đăng ký miễn phí
            và mang vé QR đến sự kiện.
          </p>
          <SearchForm onSearch={search} />
        </div>
        <div className="hero-visual">
          <img
            src="/images/conference.jpg"
            alt="Người tham dự trong khán phòng tại một sự kiện"
            fetchPriority="high"
          />
          <span className="hero-ticket">
            <span>
              <Ticket size={20} />
            </span>
            <b>
              Vé QR miễn phí<small>Sẵn sàng check-in</small>
            </b>
          </span>
        </div>
      </section>
      <section className="featured">
        <div className="section-heading">
          <div>
            <h2>Sự kiện nổi bật</h2>
            <p className="muted">Tìm hoạt động tiếp theo dành cho bạn.</p>
          </div>
          <Link className="button secondary" to="/events">
            <Search size={17} /> Tất cả sự kiện
          </Link>
        </div>
        <EventGrid result={featured} empty="Chưa có sự kiện công khai." />
      </section>
    </>
  );
}

export function EventListPage() {
  const [params, setParams] = useSearchParams();
  const query = params.get('q') || '';
  const page = params.get('page') || '1';
  const result = useApi('/events?' + new URLSearchParams({ q: query, page }));

  return (
    <section className="stack">
      <div className="page-heading">
        <h1>Khám phá sự kiện</h1>
        <p className="muted">
          Hội thảo, hoạt động CLB và sự kiện cộng đồng miễn phí.
        </p>
      </div>
      <SearchForm
        key={query}
        value={query}
        onSearch={(q) => setParams(q ? { q } : {})}
      />
      {result.meta && (
        <p className="muted">
          {result.meta.total} sự kiện{query && ' cho “' + query + '”'}
        </p>
      )}
      <EventGrid result={result} empty="Không tìm thấy sự kiện phù hợp." />
      <Pagination
        meta={result.meta}
        onPage={(next) =>
          setParams(query ? { q: query, page: next } : { page: next })
        }
      />
    </section>
  );
}

export function EventDetailPage({ renderAction }) {
  const { id } = useParams();
  const result = useApi('/events/' + id);
  const event = result.data;

  return (
    <section className="stack">
      <Link className="breadcrumb" to="/events">
        Khám phá sự kiện
      </Link>
      <Feedback loading={result.loading} error={result.error}>
        {event && (
          <>
            <div className="detail-cover">
              <img src={eventImage(event)} alt="" />
            </div>
            <div className="detail-layout">
              <article className="panel stack">
                <div className="actions">
                  <span className="badge">
                    <Ticket size={14} /> Miễn phí
                  </span>
                  <span className={'badge ' + event.status}>
                    {eventStatus[event.status]}
                  </span>
                </div>
                <h1>{event.title}</h1>
                <p className="event-location">
                  <MapPin size={18} /> {event.location}
                </p>
                <h2>Giới thiệu</h2>
                <p className="preserve-lines">{event.description}</p>
              </article>
              <aside className="panel stack">
                <h2>Thông tin tham dự</h2>
                <dl className="event-facts">
                  <div>
                    <dt>Bắt đầu</dt>
                    <dd>{formatDate(event.starts_at)}</dd>
                  </div>
                  <div>
                    <dt>Kết thúc</dt>
                    <dd>{formatDate(event.ends_at)}</dd>
                  </div>
                  <div>
                    <dt>Hạn đăng ký</dt>
                    <dd>{formatDate(event.registration_deadline)}</dd>
                  </div>
                  <div>
                    <dt>Địa điểm</dt>
                    <dd>{event.location}</dd>
                  </div>
                </dl>
                {renderAction?.(event, result.reload)}
              </aside>
            </div>
          </>
        )}
      </Feedback>
    </section>
  );
}
