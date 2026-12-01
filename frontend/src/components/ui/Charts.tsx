import React from 'react';

export interface BarChartDatum {
  label: string;
  value: number;
  maxValue?: number;
  secondaryLabel?: string;
}

export const HorizontalBarChart: React.FC<{
  data: BarChartDatum[];
  unit?: string;
  barColor?: string;
}> = ({ data, unit = '/20', barColor = 'var(--accent-primary)' }) => {
  if (data.length === 0) return null;

  return (
    <div style={{ display: 'flex', flexDirection: 'column', gap: '0.85rem' }}>
      {data.map((item) => {
        const max = item.maxValue ?? 20;
        const pct = Math.min(100, Math.max(0, (item.value / max) * 100));
        return (
          <div key={item.label} style={{ display: 'flex', flexDirection: 'column', gap: '0.35rem' }}>
            <div style={{ display: 'flex', justifyContent: 'space-between', fontSize: '0.85rem' }}>
              <span style={{ fontWeight: 500 }}>{item.label}</span>
              <span style={{ color: 'var(--text-secondary)', fontWeight: 600 }}>
                {item.value}
                {unit}
                {item.secondaryLabel ? ` · ${item.secondaryLabel}` : ''}
              </span>
            </div>
            <div className="progress-track" style={{ height: 9 }}>
              <div
                className="progress-fill"
                style={{ width: `${pct}%`, backgroundColor: barColor }}
              />
            </div>
          </div>
        );
      })}
    </div>
  );
};

export interface TrendPoint {
  label: string;
  value: number;
}

export const TrendLineChart: React.FC<{
  data: TrendPoint[];
  height?: number;
  minY?: number;
  maxY?: number;
  strokeColor?: string;
}> = ({ data, height = 190, minY = 0, maxY = 20, strokeColor = 'var(--accent-primary)' }) => {
  if (data.length === 0) return null;

  const width = 520;
  const padX = 36;
  const padY = 22;
  const innerW = width - padX * 2;
  const innerH = height - padY * 2;

  const points = data.map((d, idx) => {
    const x = padX + (data.length === 1 ? innerW / 2 : (idx / (data.length - 1)) * innerW);
    const ratio = (d.value - minY) / Math.max(1, maxY - minY);
    const y = padY + innerH - ratio * innerH;
    return { x, y, ...d };
  });

  const polyline = points.map((p) => `${p.x},${p.y}`).join(' ');

  return (
    <svg
      viewBox={`0 0 ${width} ${height}`}
      style={{ width: '100%', height: 'auto', display: 'block', overflow: 'visible' }}
      role="img"
      aria-label="Graphique d'évolution"
    >
      {[0.25, 0.5, 0.75, 1].map((step) => {
        const y = padY + innerH - step * innerH;
        return (
          <line
            key={step}
            x1={padX}
            y1={y}
            x2={width - padX}
            y2={y}
            stroke="var(--border-subtle)"
            strokeDasharray="4 4"
          />
        );
      })}
      <polyline
        fill="none"
        stroke={strokeColor}
        strokeWidth="2.8"
        strokeLinecap="round"
        strokeLinejoin="round"
        points={polyline}
      />
      {points.map((p) => (
        <g key={p.label}>
          <circle
            cx={p.x}
            cy={p.y}
            r="4.5"
            fill="var(--bg-surface)"
            stroke={strokeColor}
            strokeWidth="2.5"
          />
          <text
            x={p.x}
            y={p.y - 10}
            textAnchor="middle"
            fill="var(--text-primary)"
            fontSize="11"
            fontWeight="600"
          >
            {p.value}
          </text>
          <text
            x={p.x}
            y={height - 4}
            textAnchor="middle"
            fill="var(--text-muted)"
            fontSize="10.5"
          >
            {p.label}
          </text>
        </g>
      ))}
    </svg>
  );
};
