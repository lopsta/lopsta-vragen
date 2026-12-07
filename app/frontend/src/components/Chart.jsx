import React, { useEffect, useRef } from 'react';
import * as echarts from 'echarts';

export default function Chart({ model, height = 320 }) {
  const ref = useRef(null);
  useEffect(() => {
    if (!ref.current || !model) return undefined;
    const chart = echarts.init(ref.current);
    const option = model.type === 'likert'
      ? { tooltip: {}, grid: { left: 40, right: 20, top: 20, bottom: 60 }, xAxis: { type: 'category', data: model.labels, axisLabel: { rotate: 25 } }, yAxis: { type: 'value' }, series: [{ type: 'bar', data: model.values }] }
      : { tooltip: {}, grid: { left: 40, right: 20, top: 20, bottom: 60 }, xAxis: { type: 'category', data: model.labels, axisLabel: { rotate: 25 } }, yAxis: { type: 'value' }, series: [{ type: 'bar', data: model.values }] };
    chart.setOption(option);
    const resize = () => chart.resize(); window.addEventListener('resize', resize);
    return () => { window.removeEventListener('resize', resize); chart.dispose(); };
  }, [model]);
  return <div ref={ref} style={{ width: '100%', height }} aria-label={model?.title || 'Diagramm'} />;
}
