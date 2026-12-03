const zone = 'Asia/Ho_Chi_Minh';
const full = new Intl.DateTimeFormat('vi-VN', {
  dateStyle: 'medium',
  timeStyle: 'short',
  timeZone: zone,
});
const day = new Intl.DateTimeFormat('vi-VN', {
  dateStyle: 'medium',
  timeZone: zone,
});
const inputDate = new Intl.DateTimeFormat('sv-SE', {
  timeZone: zone,
  year: 'numeric',
  month: '2-digit',
  day: '2-digit',
  hour: '2-digit',
  minute: '2-digit',
});

export const formatDate = (value) =>
  value ? full.format(new Date(value)) : '—';
export const formatDay = (value) => day.format(new Date(value));
export const toLocalInput = (value) =>
  value ? inputDate.format(new Date(value)).replace(' ', 'T') : '';
export const toUtc = (value) =>
  value ? new Date(value + '+07:00').toISOString() : null;

export const eventStatus = {
  draft: 'Bản nháp',
  published: 'Đã công bố',
  completed: 'Đã kết thúc',
  cancelled: 'Đã hủy',
};
export const ticketStatus = {
  confirmed: 'Đã xác nhận',
  checked_in: 'Đã check-in',
  cancelled: 'Đã hủy',
};
export const roleName = {
  participant: 'Người tham dự',
  organizer: 'Ban tổ chức',
  admin: 'Quản trị viên',
};

const images = ['workshop', 'community', 'stage'];
export const eventImage = (event) =>
  '/images/' + images[(event.id - 1) % images.length] + '.jpg';
