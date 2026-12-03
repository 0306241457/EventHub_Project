import { useState } from 'react';
import { Link, NavLink, useNavigate } from 'react-router-dom';
import { api, errorMessage } from '../../api/client';
import { Feedback, Pagination } from '../../components/Feedback';
import SearchForm from '../../components/SearchForm';
import { useApi } from '../../hooks/useApi';
import { eventStatus, formatDate, roleName } from '../../utils/format';
import { useAuth } from '../auth/AuthProvider';

function AdminNav({ title }) {
  return (
    <div className="stack">
      <h1>{title}</h1>
      <nav className="admin-tabs actions" aria-label="Quản trị">
        <NavLink className="button secondary" to="/admin/users">
          Người dùng
        </NavLink>
        <NavLink className="button secondary" to="/admin/events">
          Sự kiện
        </NavLink>
      </nav>
    </div>
  );
}

function UserRoleRow({ account, busy, update }) {
  const [role, setRole] = useState(account.role);
  return (
    <tr>
      <td>{account.name}</td>
      <td>{account.email}</td>
      <td>{roleName[account.role]}</td>
      <td>
        <div className="actions role-edit">
          <select
            value={role}
            onChange={(event) => setRole(event.target.value)}
            aria-label={'Quyền mới cho ' + account.email}
            disabled={busy}
          >
            {Object.entries(roleName).map(([key, name]) => (
              <option key={key} value={key}>
                {name}
              </option>
            ))}
          </select>
          <button
            className="button secondary small"
            disabled={busy || role === account.role}
            onClick={() => update(account, role)}
          >
            Cập nhật
          </button>
        </div>
      </td>
    </tr>
  );
}

export function AdminUsersPage() {
  const { user, refreshUser } = useAuth();
  const navigate = useNavigate();
  const [page, setPage] = useState(1);
  const [query, setQuery] = useState('');
  const [pending, setPending] = useState(false);
  const [notice, setNotice] = useState(null);
  const result = useApi(
    '/admin/users?' + new URLSearchParams({ page, q: query }),
  );

  async function update(account, role) {
    if (
      !window.confirm(
        'Đổi quyền của ' + account.email + ' thành ' + roleName[role] + '?',
      )
    )
      return;
    setPending(true);
    setNotice(null);
    try {
      await api('patch', '/admin/users/' + account.id + '/role', {
        data: { role },
      });
      if (account.id === user.id && role !== 'admin') {
        await refreshUser();
        navigate(role === 'organizer' ? '/organizer/events' : '/', {
          replace: true,
        });
        return;
      }
      result.reload();
      setNotice({ kind: 'success', message: 'Đã cập nhật quyền.' });
    } catch (cause) {
      setNotice({ kind: 'danger', message: errorMessage(cause) });
    } finally {
      setPending(false);
    }
  }

  return (
    <section className="stack">
      <AdminNav title="Quản trị người dùng" />
      <SearchForm
        onSearch={(value) => {
          setQuery(value);
          setPage(1);
        }}
        placeholder="Tên hoặc email người dùng"
      />
      {notice && (
        <p
          className={'notice ' + notice.kind}
          role={notice.kind === 'danger' ? 'alert' : 'status'}
        >
          {notice.message}
        </p>
      )}
      <Feedback
        loading={result.loading}
        error={result.error}
        empty={result.data?.length === 0 ? 'Không tìm thấy người dùng.' : ''}
      >
        {result.data && (
          <div className="panel table-scroll">
            <table>
              <thead>
                <tr>
                  <th>Họ và tên</th>
                  <th>Email</th>
                  <th>Quyền hiện tại</th>
                  <th>Đổi quyền</th>
                </tr>
              </thead>
              <tbody>
                {result.data.map((account) => (
                  <UserRoleRow
                    key={account.id + '-' + account.role}
                    account={account}
                    busy={pending}
                    update={update}
                  />
                ))}
              </tbody>
            </table>
          </div>
        )}
      </Feedback>
      <Pagination meta={result.meta} onPage={setPage} />
    </section>
  );
}

export function AdminEventsPage() {
  const [page, setPage] = useState(1);
  const [query, setQuery] = useState('');
  const [status, setStatus] = useState('');
  const [pending, setPending] = useState(false);
  const [notice, setNotice] = useState(null);
  const result = useApi(
    '/admin/events?' + new URLSearchParams({ page, q: query, status }),
  );

  async function cancelEvent(event) {
    if (!window.confirm('Hủy sự kiện “' + event.title + '”?')) return;
    setPending(true);
    setNotice(null);
    try {
      await api('post', '/events/' + event.id + '/cancel');
      result.reload();
      setNotice({ kind: 'success', message: 'Đã hủy sự kiện.' });
    } catch (cause) {
      setNotice({ kind: 'danger', message: errorMessage(cause) });
    } finally {
      setPending(false);
    }
  }

  return (
    <section className="stack">
      <AdminNav title="Quản trị sự kiện" />
      <div className="filter-row">
        <SearchForm
          onSearch={(value) => {
            setQuery(value);
            setPage(1);
          }}
        />
        <label>
          Trạng thái
          <select
            value={status}
            onChange={(event) => {
              setStatus(event.target.value);
              setPage(1);
            }}
          >
            <option value="">Tất cả</option>
            {Object.entries(eventStatus).map(([key, label]) => (
              <option key={key} value={key}>
                {label}
              </option>
            ))}
          </select>
        </label>
      </div>
      {notice && (
        <p
          className={'notice ' + notice.kind}
          role={notice.kind === 'danger' ? 'alert' : 'status'}
        >
          {notice.message}
        </p>
      )}
      <Feedback
        loading={result.loading}
        error={result.error}
        empty={result.data?.length === 0 ? 'Không tìm thấy sự kiện.' : ''}
      >
        {result.data && (
          <div className="panel table-scroll">
            <table>
              <thead>
                <tr>
                  <th>Sự kiện</th>
                  <th>Bắt đầu</th>
                  <th>Trạng thái</th>
                  <th>Thao tác</th>
                </tr>
              </thead>
              <tbody>
                {result.data.map((event) => (
                  <tr key={event.id}>
                    <td>{event.title}</td>
                    <td>{formatDate(event.starts_at)}</td>
                    <td>
                      <span className={'badge ' + event.status}>
                        {eventStatus[event.status]}
                      </span>
                    </td>
                    <td>
                      <div className="actions">
                        <Link
                          className="button secondary small"
                          to={'/organizer/events/' + event.id + '/edit'}
                        >
                          Chi tiết
                        </Link>
                        {(event.status === 'draft' ||
                          (event.status === 'published' &&
                            Date.now() < Date.parse(event.ends_at))) && (
                          <button
                            className="button secondary small"
                            disabled={pending}
                            onClick={() => cancelEvent(event)}
                          >
                            Hủy sự kiện
                          </button>
                        )}
                      </div>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </Feedback>
      <Pagination meta={result.meta} onPage={setPage} />
    </section>
  );
}
