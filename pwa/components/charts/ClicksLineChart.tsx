"use client";

import { LineChart, Line, XAxis, YAxis, CartesianGrid, Tooltip, ResponsiveContainer, Legend } from 'recharts';
import { format, parseISO } from 'date-fns';
import { fr } from 'date-fns/locale';

interface ClickData {
  date: string;
  clicks: number;
}

interface Props {
  data: ClickData[];
  title?: string;
}

export const ClicksLineChart = ({ data, title = "Évolution des Clics" }: Props) => {
  const formattedData = data.map(item => ({
    ...item,
    formattedDate: format(parseISO(item.date), 'dd MMM', { locale: fr })
  }));

  return (
    <div style={{ width: '100%', height: 300 }}>
      <h3 style={{ marginBottom: 16, fontSize: 18, fontWeight: 600 }}>{title}</h3>
      <ResponsiveContainer width="100%" height="100%">
        <LineChart data={formattedData} margin={{ top: 5, right: 30, left: 20, bottom: 5 }}>
          <CartesianGrid strokeDasharray="3 3" />
          <XAxis
            dataKey="formattedDate"
            style={{ fontSize: 12 }}
          />
          <YAxis
            style={{ fontSize: 12 }}
          />
          <Tooltip
            contentStyle={{ backgroundColor: '#fff', border: '1px solid #ccc' }}
            labelStyle={{ fontWeight: 'bold' }}
          />
          <Legend />
          <Line
            type="monotone"
            dataKey="clicks"
            stroke="#1976d2"
            strokeWidth={2}
            name="Clics"
            dot={{ fill: '#1976d2', r: 4 }}
            activeDot={{ r: 6 }}
          />
        </LineChart>
      </ResponsiveContainer>
    </div>
  );
};
