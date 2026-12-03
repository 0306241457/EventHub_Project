import { useEffect, useRef, useState } from 'react';
import { Camera, ScanLine } from 'lucide-react';
import { Link, useParams } from 'react-router-dom';
import { api, errorMessage } from '../../api/client';
import { Feedback } from '../../components/Feedback';
import { useApi } from '../../hooks/useApi';
import { formatDate } from '../../utils/format';
import { useAuth } from '../auth/AuthProvider';

export function Scanner({ event }) {
  const camera = useRef(null);
  const currentScan = useRef(null);
  const inFlight = useRef(false);
  const mounted = useRef(false);
  const [cameraState, setCameraState] = useState('off');
  const [cameraError, setCameraError] = useState('');
  const [result, setResult] = useState(null);
  const [pending, setPending] = useState(false);
  const [manualToken, setManualToken] = useState('');

  function releaseCamera() {
    const scan = currentScan.current;
    currentScan.current = null;
    scan?.controls?.stop();
    scan?.stream?.getTracks().forEach((track) => track.stop());
    if (camera.current) camera.current.srcObject = null;
  }

  useEffect(() => {
    mounted.current = true;
    return () => {
      mounted.current = false;
      releaseCamera();
    };
  }, []);

  async function checkIn(token) {
    if (inFlight.current || !mounted.current) return;
    inFlight.current = true;
    releaseCamera();
    setCameraState('off');
    setResult(null);
    setPending(true);
    try {
      const { data } = await api('post', '/events/' + event.id + '/check-in', {
        data: { token },
      });
      if (mounted.current) {
        setResult({
          kind: 'success',
          message:
            'Check-in thành công lúc ' + formatDate(data.checked_in_at) + '.',
        });
        setManualToken('');
      }
    } catch (cause) {
      if (mounted.current) {
        setResult({
          kind:
            cause.response?.data?.code === 'ALREADY_CHECKED_IN'
              ? 'warning'
              : 'danger',
          message: errorMessage(cause),
        });
      }
    } finally {
      inFlight.current = false;
      if (mounted.current) setPending(false);
    }
  }

  async function startCamera() {
    if (currentScan.current || inFlight.current) return;
    setCameraError('');
    if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia) {
      setCameraError(
        'Camera cần HTTPS hoặc localhost. Bạn có thể nhập mã vé bên dưới.',
      );
      return;
    }

    const scan = {};
    currentScan.current = scan;
    setCameraState('starting');
    try {
      scan.stream = await navigator.mediaDevices.getUserMedia({
        video: { facingMode: { ideal: 'environment' } },
        audio: false,
      });
      if (currentScan.current !== scan) {
        scan.stream.getTracks().forEach((track) => track.stop());
        return;
      }
      const { BrowserQRCodeReader } = await import('@zxing/browser');
      if (currentScan.current !== scan) return;

      const reader = new BrowserQRCodeReader();
      scan.controls = await reader.decodeFromStream(
        scan.stream,
        camera.current,
        (decoded, _error, controls) => {
          if (decoded && currentScan.current === scan) {
            scan.controls = controls;
            checkIn(decoded.getText());
          }
        },
      );
      if (currentScan.current === scan) setCameraState('running');
      else scan.controls.stop();
    } catch (error) {
      if (currentScan.current !== scan) return;
      releaseCamera();
      setCameraState('off');
      setCameraError(
        error.name === 'NotAllowedError'
          ? 'Quyền camera đã bị từ chối. Bạn có thể nhập mã vé bên dưới.'
          : 'Không mở được camera. Bạn có thể nhập mã vé bên dưới.',
      );
    }
  }

  return (
    <div className="panel stack">
      <p className="muted">
        Khung giờ check-in từ {formatDate(event.checkin_opens_at)} đến{' '}
        {formatDate(event.ends_at)}.
      </p>
      <div
        className={
          'scanner-window ' + (cameraState === 'off' ? 'inactive' : '')
        }
      >
        <video
          ref={camera}
          muted
          playsInline
          aria-label="Xem trước camera"
          hidden={cameraState === 'off'}
        />
        <div className="scanner-frame" aria-hidden="true">
          <ScanLine size={50} />
        </div>
      </div>
      <div className="actions">
        {cameraState === 'off' ? (
          <button
            className="button primary"
            disabled={pending}
            onClick={startCamera}
          >
            <Camera size={19} /> Mở camera
          </button>
        ) : (
          <button
            className="button secondary"
            onClick={() => {
              releaseCamera();
              setCameraState('off');
            }}
          >
            {cameraState === 'starting' ? 'Dừng mở camera' : 'Tắt camera'}
          </button>
        )}
      </div>
      {cameraError && (
        <p className="notice danger" role="alert">
          {cameraError}
        </p>
      )}
      <form
        className="stack"
        onSubmit={(submit) => {
          submit.preventDefault();
          if (manualToken.trim()) checkIn(manualToken.trim());
        }}
      >
        <label>
          Mã vé nhập tay
          <input
            value={manualToken}
            onChange={(change) => setManualToken(change.target.value)}
            autoComplete="off"
            spellCheck={false}
            maxLength={512}
            required
          />
        </label>
        <button
          className="button secondary"
          disabled={pending || !manualToken.trim()}
        >
          {pending ? 'Đang xác minh…' : 'Xác minh mã vé'}
        </button>
      </form>
      {result && (
        <p
          className={'notice ' + result.kind}
          role={result.kind === 'success' ? 'status' : 'alert'}
        >
          {result.message}
        </p>
      )}
    </div>
  );
}

export default function CheckInPage() {
  const { id } = useParams();
  const { user } = useAuth();
  const event = useApi('/events/' + id);

  return (
    <section className="stack narrow">
      <Link className="breadcrumb" to="/organizer/events">
        Quản lý sự kiện
      </Link>
      <h1>Check-in sự kiện</h1>
      <Feedback loading={event.loading} error={event.error}>
        {event.data &&
          (user.role === 'admin' || user.id === event.data.organizer_id ? (
            <>
              <h2>{event.data.title}</h2>
              <Scanner key={id} event={event.data} />
            </>
          ) : (
            <p className="notice danger" role="alert">
              Bạn không có quyền check-in sự kiện này.
            </p>
          ))}
      </Feedback>
    </section>
  );
}
