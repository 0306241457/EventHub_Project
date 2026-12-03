import { useEffect, useRef } from 'react';
import {
  ArcElement,
  Chart,
  DoughnutController,
  Legend,
  Tooltip,
} from 'chart.js';

Chart.register(ArcElement, DoughnutController, Legend, Tooltip);

export default function AttendanceChart({ checkedIn, confirmed }) {
  const canvas = useRef(null);

  useEffect(() => {
    const chart = new Chart(canvas.current, {
      type: 'doughnut',
      data: {
        labels: ['Đã check-in', 'Chưa check-in'],
        datasets: [
          {
            data: [checkedIn, confirmed],
            backgroundColor: ['#5b35cb', '#ded2fb'],
            borderWidth: 0,
            hoverOffset: 5,
          },
        ],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '67%',
        plugins: {
          legend: {
            position: 'bottom',
            labels: { padding: 16, usePointStyle: true },
          },
        },
      },
    });

    return () => chart.destroy();
  }, [checkedIn, confirmed]);

  return (
    <div className="chart-area">
      <canvas
        ref={canvas}
        role="img"
        aria-label={'Đã check-in ' + checkedIn + ', chưa check-in ' + confirmed}
      />
    </div>
  );
}
