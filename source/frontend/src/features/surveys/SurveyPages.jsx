import { useState } from 'react';
import { CirclePlus, ClipboardList } from 'lucide-react';
import { Link, useParams } from 'react-router-dom';
import { api, errorMessage } from '../../api/client';
import { Feedback } from '../../components/Feedback';
import { useApi } from '../../hooks/useApi';
import { formatDate, toLocalInput, toUtc } from '../../utils/format';
import { useAuth } from '../auth/AuthProvider';

function ParticipantForm({ survey, eventId }) {
  const [sent, setSent] = useState(survey.has_responded);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');

  async function submit(event) {
    event.preventDefault();
    const form = new FormData(event.currentTarget);
    const answers = survey.questions.flatMap((question) => {
      const value = form.get(String(question.id));
      return value
        ? [
            {
              question_id: question.id,
              value: question.type === 'rating' ? Number(value) : value,
            },
          ]
        : [];
    });
    setBusy(true);
    setError('');
    try {
      await api('post', '/events/' + eventId + '/survey/responses', {
        data: { answers },
      });
      setSent(true);
    } catch (cause) {
      if (cause.response?.data?.code === 'SURVEY_ALREADY_SUBMITTED')
        setSent(true);
      else setError(errorMessage(cause));
    } finally {
      setBusy(false);
    }
  }

  return (
    <article className="panel stack">
      <h1>{survey.title}</h1>
      {survey.closes_at && (
        <p className="muted">Hạn phản hồi {formatDate(survey.closes_at)}.</p>
      )}
      {sent ? (
        <p className="notice success" role="status">
          Cảm ơn bạn đã gửi phản hồi.
        </p>
      ) : survey.is_open ? (
        <form className="stack" onSubmit={submit}>
          {survey.questions.map((question) => (
            <label key={question.id}>
              {question.prompt}
              {question.required ? ' *' : ''}
              {question.type === 'rating' ? (
                <select
                  name={question.id}
                  defaultValue=""
                  required={question.required}
                >
                  <option value="">Chọn điểm</option>
                  {[1, 2, 3, 4, 5].map((value) => (
                    <option key={value} value={value}>
                      {value} / 5
                    </option>
                  ))}
                </select>
              ) : (
                <textarea
                  name={question.id}
                  required={question.required}
                  maxLength={3000}
                />
              )}
            </label>
          ))}
          {error && (
            <p className="notice danger" role="alert">
              {error}
            </p>
          )}
          <button className="button primary" disabled={busy}>
            {busy ? 'Đang gửi…' : 'Gửi phản hồi'}
          </button>
        </form>
      ) : (
        <p className="notice">Khảo sát hiện đã đóng.</p>
      )}
    </article>
  );
}

export function ParticipantSurveyPage() {
  const { id } = useParams();
  const survey = useApi('/events/' + id + '/survey');
  return (
    <section className="stack narrow">
      <Link className="breadcrumb" to="/my-tickets">
        Vé của tôi
      </Link>
      <Feedback
        loading={survey.loading}
        error={
          survey.status === 404
            ? 'Chưa có khảo sát được công bố cho sự kiện này.'
            : survey.error
        }
      >
        {survey.data && (
          <ParticipantForm key={id} survey={survey.data} eventId={id} />
        )}
      </Feedback>
    </section>
  );
}

const blank = () => ({
  key: crypto.randomUUID?.() || Math.random().toString(36),
  prompt: '',
  type: 'rating',
  required: true,
});

function SurveyResults({ result }) {
  return (
    <section className="panel stack">
      <h2>Kết quả khảo sát</h2>
      <Feedback
        loading={result.loading}
        error={result.error}
        empty={result.data?.response_count === 0 ? 'Chưa có phản hồi.' : ''}
      >
        {result.data && (
          <>
            <p className="muted">{result.data.response_count} phản hồi</p>
            {result.data.questions.map((question) => (
              <div className="survey-result stack compact" key={question.id}>
                <h3>{question.prompt}</h3>
                {question.type === 'rating' ? (
                  <>
                    <p>
                      {question.average === null
                        ? 'Chưa có điểm đánh giá.'
                        : question.average +
                          ' / 5 · ' +
                          question.answer_count +
                          ' lượt đánh giá'}
                    </p>
                    {question.answer_count > 0 && (
                      <dl className="rating-bars">
                        {[1, 2, 3, 4, 5].map((rating) => (
                          <div key={rating}>
                            <dt>{rating} / 5</dt>
                            <dd>
                              <meter
                                min="0"
                                max={question.answer_count}
                                value={question.distribution[rating]}
                                aria-label={'Số phản hồi chấm ' + rating}
                              />{' '}
                              {question.distribution[rating]}
                            </dd>
                          </div>
                        ))}
                      </dl>
                    )}
                  </>
                ) : question.texts.length > 0 ? (
                  <ul className="text-answers">
                    {question.texts.map((text, index) => (
                      <li key={index}>{text}</li>
                    ))}
                  </ul>
                ) : (
                  <p className="muted">Chưa có câu trả lời.</p>
                )}
              </div>
            ))}
          </>
        )}
      </Feedback>
    </section>
  );
}

function SurveyEditor({ event, initial }) {
  const [survey, setSurvey] = useState(initial);
  const [title, setTitle] = useState(initial?.title || '');
  const [closes, setCloses] = useState(toLocalInput(initial?.closes_at));
  const [published, setPublished] = useState(initial?.is_published || false);
  const [questions, setQuestions] = useState(() =>
    initial
      ? initial.questions.map((question) => ({ ...question, key: question.id }))
      : [blank()],
  );
  const [busy, setBusy] = useState(false);
  const [feedback, setFeedback] = useState(null);
  const surveyPath = '/events/' + event.id + '/survey';
  const results = useApi(survey ? surveyPath + '/results' : null);
  const immutable = results.data?.response_count > 0;
  const cancelled = event.status === 'cancelled';

  function changeQuestion(key, values) {
    setQuestions((current) =>
      current.map((question) =>
        question.key === key ? { ...question, ...values } : question,
      ),
    );
  }

  async function submit(form) {
    form.preventDefault();
    setBusy(true);
    setFeedback(null);
    try {
      const data = { title, closes_at: toUtc(closes), is_published: published };
      if (!immutable)
        data.questions = questions.map(({ prompt, type, required }) => ({
          prompt,
          type,
          required,
        }));
      const reply = await api(survey ? 'patch' : 'post', surveyPath, { data });
      setSurvey(reply.data);
      setQuestions(
        reply.data.questions.map((question) => ({
          ...question,
          key: question.id,
        })),
      );
      setFeedback({
        kind: 'success',
        message: reply.data.is_published
          ? 'Khảo sát đã được công bố.'
          : 'Đã lưu bản nháp khảo sát.',
      });
      results.reload();
    } catch (cause) {
      setFeedback({ kind: 'danger', message: errorMessage(cause) });
    } finally {
      setBusy(false);
    }
  }

  return (
    <>
      <form className="panel stack" onSubmit={submit}>
        {cancelled && <p className="notice">Sự kiện đã hủy.</p>}
        <fieldset className="stack" disabled={cancelled || busy}>
          <label>
            Tiêu đề khảo sát
            <input
              value={title}
              onChange={(event) => setTitle(event.target.value)}
              maxLength={180}
              required
            />
          </label>
          <label>
            Hạn phản hồi (giờ Việt Nam)
            <input
              type="datetime-local"
              value={closes}
              onChange={(event) => setCloses(event.target.value)}
            />
          </label>
          <label className="check-label">
            <input
              type="checkbox"
              checked={published}
              onChange={(event) => setPublished(event.target.checked)}
            />{' '}
            Công bố khảo sát
          </label>
          {Date.now() <= Date.parse(event.ends_at) && (
            <p className="muted">Có thể công bố sau khi sự kiện kết thúc.</p>
          )}
          <fieldset className="questions stack" disabled={immutable}>
            <legend>Câu hỏi</legend>
            {questions.map((question, index) => (
              <div className="question-fields stack compact" key={question.key}>
                <label>
                  Câu {index + 1}
                  <input
                    value={question.prompt}
                    onChange={(event) =>
                      changeQuestion(question.key, {
                        prompt: event.target.value,
                      })
                    }
                    maxLength={500}
                    required
                  />
                </label>
                <div className="actions">
                  <label>
                    Loại câu hỏi
                    <select
                      value={question.type}
                      onChange={(event) =>
                        changeQuestion(question.key, {
                          type: event.target.value,
                        })
                      }
                    >
                      <option value="rating">Đánh giá 1–5</option>
                      <option value="text">Văn bản</option>
                    </select>
                  </label>
                  <label className="check-label">
                    <input
                      type="checkbox"
                      checked={question.required}
                      onChange={(event) =>
                        changeQuestion(question.key, {
                          required: event.target.checked,
                        })
                      }
                    />{' '}
                    Bắt buộc
                  </label>
                  <button
                    type="button"
                    className="button secondary small"
                    disabled={questions.length === 1}
                    onClick={() =>
                      setQuestions((current) =>
                        current.filter((item) => item.key !== question.key),
                      )
                    }
                  >
                    Xóa câu hỏi
                  </button>
                </div>
              </div>
            ))}
            <button
              type="button"
              className="button secondary"
              disabled={questions.length >= 30}
              onClick={() => setQuestions((current) => [...current, blank()])}
            >
              <CirclePlus size={18} /> Thêm câu hỏi
            </button>
          </fieldset>
          {immutable && (
            <p className="muted">Đã có phản hồi. Câu hỏi đã được khóa.</p>
          )}
        </fieldset>
        {feedback && (
          <p
            className={'notice ' + feedback.kind}
            role={feedback.kind === 'danger' ? 'alert' : 'status'}
          >
            {feedback.message}
          </p>
        )}
        {!cancelled && (
          <button className="button primary" disabled={busy}>
            <ClipboardList size={18} /> {busy ? 'Đang lưu…' : 'Lưu khảo sát'}
          </button>
        )}
      </form>
      {survey && <SurveyResults result={results} />}
    </>
  );
}

export function OrganizerSurveyPage() {
  const { id } = useParams();
  const { user } = useAuth();
  const event = useApi('/events/' + id);
  const canManage =
    event.data &&
    (user.role === 'admin' || user.id === event.data.organizer_id);
  const survey = useApi(canManage ? '/events/' + id + '/survey' : null);

  return (
    <section className="stack narrow">
      <Link className="breadcrumb" to="/organizer/events">
        Quản lý sự kiện
      </Link>
      <h1>Quản lý khảo sát</h1>
      <Feedback loading={event.loading} error={event.error}>
        {event.data &&
          (canManage ? (
            <>
              <h2>{event.data.title}</h2>
              <Feedback
                loading={survey.loading}
                error={survey.status === 404 ? '' : survey.error}
              >
                {(survey.data || survey.status === 404) && (
                  <SurveyEditor
                    key={id}
                    event={event.data}
                    initial={survey.data}
                  />
                )}
              </Feedback>
            </>
          ) : (
            <p className="notice danger" role="alert">
              Bạn không có quyền quản lý khảo sát này.
            </p>
          ))}
      </Feedback>
    </section>
  );
}
