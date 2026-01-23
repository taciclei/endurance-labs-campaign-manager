"use client";

import { BarChart, Bar, XAxis, YAxis, CartesianGrid, Tooltip, ResponsiveContainer, Legend, Cell } from 'recharts';

interface GeoData {
  country: string;
  clicks: number;
}

interface Props {
  data: GeoData[];
  title?: string;
}

const COLORS = ['#1976d2', '#42a5f5', '#64b5f6', '#90caf9', '#bbdefb'];

export const GeographyBarChart = ({ data, title = "Répartition Géographique" }: Props) => {
  // Sort by clicks descending and take top 5
  const topCountries = [...data]
    .sort((a, b) => b.clicks - a.clicks)
    .slice(0, 5);

  return (
    <div style={{ width: '100%', height: 300 }}>
      <h3 style={{ marginBottom: 16, fontSize: 18, fontWeight: 600 }}>{title}</h3>
      <ResponsiveContainer width="100%" height="100%">
        <BarChart data={topCountries} margin={{ top: 5, right: 30, left: 20, bottom: 5 }}>
          <CartesianGrid strokeDasharray="3 3" />
          <XAxis
            dataKey="country"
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
          <Bar dataKey="clicks" name="Clics">
            {topCountries.map((entry, index) => (
              <Cell key={`cell-${index}`} fill={COLORS[index % COLORS.length]} />
            ))}
          </Bar>
        </BarChart>
      </ResponsiveContainer>
    </div>
  );
};
