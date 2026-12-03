import { useState } from 'react';
import { Search } from 'lucide-react';

export default function SearchForm({
  value = '',
  onSearch,
  placeholder = 'Tên sự kiện hoặc địa điểm',
}) {
  const [query, setQuery] = useState(value);
  return (
    <form
      className="search-form"
      role="search"
      onSubmit={(event) => {
        event.preventDefault();
        onSearch(query.trim());
      }}
    >
      <label className="search-field">
        <Search size={20} />
        <input
          type="search"
          value={query}
          maxLength={150}
          onChange={(event) => setQuery(event.target.value)}
          placeholder={placeholder}
          aria-label={placeholder}
        />
      </label>
      <button className="button primary">Tìm kiếm</button>
    </form>
  );
}
