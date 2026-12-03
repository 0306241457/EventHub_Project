export function Feedback({ loading, error, empty, children }) {
  if (loading)
    return (
      <p className="status-panel" role="status">
        Đang tải dữ liệu…
      </p>
    );
  if (error)
    return (
      <p className="notice danger" role="alert">
        {error}
      </p>
    );
  if (empty) return <p className="status-panel">{empty}</p>;
  return children;
}

export function Pagination({ meta, onPage }) {
  if (!meta || meta.last_page <= 1) return null;
  return (
    <nav className="pagination" aria-label="Phân trang">
      <button
        className="button secondary small"
        disabled={meta.current_page <= 1}
        onClick={() => onPage(meta.current_page - 1)}
      >
        Trang trước
      </button>
      <span>
        {meta.current_page} / {meta.last_page}
      </span>
      <button
        className="button secondary small"
        disabled={meta.current_page >= meta.last_page}
        onClick={() => onPage(meta.current_page + 1)}
      >
        Trang sau
      </button>
    </nav>
  );
}
