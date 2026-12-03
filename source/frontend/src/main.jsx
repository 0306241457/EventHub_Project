import { createRoot } from 'react-dom/client';
import { BrowserRouter, Route, Routes } from 'react-router-dom';
import { AuthProvider, RequireRole } from './features/auth/AuthProvider';
import AuthPage from './features/auth/AuthPage';
import {
  EventDetailPage,
  EventListPage,
  HomePage,
} from './features/events/PublicEvents';
import {
  EventFormPage,
  OrganizerEventsPage,
} from './features/events/OrganizerEvents';
import RegisterForEvent from './features/registration/RegisterForEvent';
import { MyTicketsPage, TicketPage } from './features/tickets/TicketPages';
import CheckInPage from './features/checkin/CheckInPage';
import {
  OrganizerSurveyPage,
  ParticipantSurveyPage,
} from './features/surveys/SurveyPages';
import DashboardPage from './features/dashboard/DashboardPage';
import { AdminEventsPage, AdminUsersPage } from './features/admin/AdminPages';
import SiteLayout from './layouts/SiteLayout';
import './styles.css';

createRoot(document.getElementById('root')).render(
  <BrowserRouter>
    <AuthProvider>
      <Routes>
        <Route element={<SiteLayout />}>
          <Route index element={<HomePage />} />
          <Route path="events" element={<EventListPage />} />
          <Route
            path="events/:id"
            element={
              <EventDetailPage
                renderAction={(event) => (
                  <RegisterForEvent key={event.id} event={event} />
                )}
              />
            }
          />
          <Route
            path="events/:id/survey"
            element={
              <RequireRole roles={['participant']}>
                <ParticipantSurveyPage />
              </RequireRole>
            }
          />
          <Route
            path="my-tickets"
            element={
              <RequireRole roles={['participant']}>
                <MyTicketsPage />
              </RequireRole>
            }
          />
          <Route
            path="my-tickets/:id"
            element={
              <RequireRole>
                <TicketPage />
              </RequireRole>
            }
          />
          <Route
            path="organizer/events"
            element={
              <RequireRole roles={['organizer', 'admin']}>
                <OrganizerEventsPage />
              </RequireRole>
            }
          />
          <Route
            path="organizer/events/new"
            element={
              <RequireRole roles={['organizer', 'admin']}>
                <EventFormPage create />
              </RequireRole>
            }
          />
          <Route
            path="organizer/events/:id/edit"
            element={
              <RequireRole roles={['organizer', 'admin']}>
                <EventFormPage />
              </RequireRole>
            }
          />
          <Route
            path="organizer/events/:id/checkin"
            element={
              <RequireRole roles={['organizer', 'admin']}>
                <CheckInPage />
              </RequireRole>
            }
          />
          <Route
            path="organizer/events/:id/survey"
            element={
              <RequireRole roles={['organizer', 'admin']}>
                <OrganizerSurveyPage />
              </RequireRole>
            }
          />
          <Route
            path="organizer/events/:id/dashboard"
            element={
              <RequireRole roles={['organizer', 'admin']}>
                <DashboardPage />
              </RequireRole>
            }
          />
          <Route
            path="admin/users"
            element={
              <RequireRole roles={['admin']}>
                <AdminUsersPage />
              </RequireRole>
            }
          />
          <Route
            path="admin/events"
            element={
              <RequireRole roles={['admin']}>
                <AdminEventsPage />
              </RequireRole>
            }
          />
          <Route path="login" element={<AuthPage key="login" mode="login" />} />
          <Route
            path="register"
            element={<AuthPage key="register" mode="register" />}
          />
          <Route
            path="*"
            element={<p className="status-panel">Không tìm thấy trang.</p>}
          />
        </Route>
      </Routes>
    </AuthProvider>
  </BrowserRouter>,
);
