"use client";

import {
  Show,
  SimpleShowLayout,
  TextField,
  DateField,
  NumberField,
  ReferenceField,
  useRecordContext,
  useGetList,
  Loading,
  Error as RaError,
  TopToolbar,
  EditButton,
  ListButton,
} from "react-admin";
import { Card, CardContent, Typography, Grid, Box, Chip, Button } from "@mui/material";
import { Visibility as ViewIcon } from "@mui/icons-material";
import { ClicksLineChart } from "../charts/ClicksLineChart";
import { GeographyBarChart } from "../charts/GeographyBarChart";
import { DateRangePicker, useDateRange } from "../charts/DateRangePicker";
import { useState } from "react";
import { useNavigate } from "react-router-dom";

const StatusChip = () => {
  const record = useRecordContext();
  if (!record) return null;

  const statusColors: Record<string, "success" | "warning" | "default" | "error"> = {
    active: "success",
    paused: "warning",
    completed: "default",
    draft: "error",
  };

  const statusLabels: Record<string, string> = {
    active: "Active",
    paused: "En pause",
    completed: "Terminée",
    draft: "Brouillon",
  };

  return (
    <Chip
      label={statusLabels[record.status] || record.status}
      color={statusColors[record.status] || "default"}
      size="medium"
    />
  );
};

const CampaignHeader = () => {
  const record = useRecordContext();
  if (!record) return null;

  return (
    <Box
      sx={{
        background: "linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%)",
        borderRadius: 4,
        padding: 4,
        color: "white",
        mb: 3,
      }}
    >
      <Box sx={{ display: "flex", alignItems: "center", justifyContent: "space-between" }}>
        <Box>
          <Typography variant="h4" sx={{ fontWeight: 700, mb: 1 }}>
            {record.name}
          </Typography>
          {record.description && (
            <Typography variant="body1" sx={{ opacity: 0.9, mb: 2 }}>
              {record.description}
            </Typography>
          )}
          <Box sx={{ display: "flex", gap: 1 }}>
            <StatusChip />
          </Box>
        </Box>
        <Box sx={{ display: "flex", gap: 3 }}>
          <Box sx={{ textAlign: "center" }}>
            <Typography variant="h3" sx={{ fontWeight: 700 }}>
              {record.totalChannels || 0}
            </Typography>
            <Typography variant="body2" sx={{ opacity: 0.8 }}>
              Canaux
            </Typography>
          </Box>
          <Box sx={{ textAlign: "center" }}>
            <Typography variant="h3" sx={{ fontWeight: 700 }}>
              {(record.totalClicks || 0).toLocaleString("fr-FR")}
            </Typography>
            <Typography variant="body2" sx={{ opacity: 0.8 }}>
              Clics total
            </Typography>
          </Box>
        </Box>
      </Box>
    </Box>
  );
};

const CampaignCharts = ({ dateRange }: { dateRange: { startDate: Date; endDate: Date } }) => {
  const campaign = useRecordContext();

  // Mock data for demonstration - replace with real API calls filtered by dateRange
  const clicksData = [
    { date: "2026-01-10", clicks: 45 },
    { date: "2026-01-11", clicks: 52 },
    { date: "2026-01-12", clicks: 61 },
    { date: "2026-01-13", clicks: 48 },
    { date: "2026-01-14", clicks: 70 },
    { date: "2026-01-15", clicks: 65 },
    { date: "2026-01-16", clicks: 58 },
  ];

  const geoData = [
    { country: "France", clicks: 245 },
    { country: "États-Unis", clicks: 180 },
    { country: "Canada", clicks: 120 },
    { country: "Belgique", clicks: 95 },
    { country: "Suisse", clicks: 75 },
  ];

  return (
    <Grid container spacing={3} sx={{ mb: 3 }}>
      <Grid item xs={12} md={6}>
        <Card>
          <CardContent>
            <ClicksLineChart data={clicksData} />
          </CardContent>
        </Card>
      </Grid>
      <Grid item xs={12} md={6}>
        <Card>
          <CardContent>
            <GeographyBarChart data={geoData} />
          </CardContent>
        </Card>
      </Grid>
    </Grid>
  );
};

const ChannelsList = () => {
  const campaign = useRecordContext();
  const navigate = useNavigate();
  const { data: channels, isLoading, error } = useGetList(
    "admin/channels",
    {
      pagination: { page: 1, perPage: 100 },
      sort: { field: "name", order: "ASC" },
      filter: { campaign: campaign?.id },
    }
  );

  if (isLoading) return <Loading />;
  if (error) return <RaError error={error} />;

  return (
    <Card>
      <CardContent>
        <Typography variant="h6" gutterBottom sx={{ fontWeight: 600 }}>
          Canaux de diffusion
        </Typography>
        <Box sx={{ mt: 2 }}>
          {channels && channels.length > 0 ? (
            <Box sx={{ display: "flex", flexDirection: "column", gap: 2 }}>
              {channels.map((channel: any) => (
                <Card
                  key={channel.id}
                  variant="outlined"
                  sx={{
                    cursor: "pointer",
                    transition: "all 0.2s ease",
                    "&:hover": {
                      borderColor: "#2563eb",
                      transform: "translateX(4px)",
                    },
                  }}
                  onClick={() => navigate(`/admin/channels/${encodeURIComponent(channel.id)}/show`)}
                >
                  <CardContent sx={{ py: 2 }}>
                    <Grid container spacing={2} alignItems="center">
                      <Grid item xs={12} md={4}>
                        <Typography variant="subtitle1" fontWeight="bold">
                          {channel.name}
                        </Typography>
                        <Typography variant="body2" color="textSecondary">
                          {channel.bitlink || "N/A"}
                        </Typography>
                      </Grid>
                      <Grid item xs={12} md={4}>
                        <Typography variant="body2" color="textSecondary">
                          URL cible
                        </Typography>
                        <Typography variant="body2" noWrap>
                          {channel.targetUrl}
                        </Typography>
                      </Grid>
                      <Grid item xs={12} md={3} textAlign="right">
                        <Typography variant="h5" color="primary">
                          {(channel.totalClicks || 0).toLocaleString("fr-FR")}
                        </Typography>
                        <Typography variant="body2" color="textSecondary">
                          clics
                        </Typography>
                      </Grid>
                      <Grid item xs={12} md={1} textAlign="right">
                        <ViewIcon sx={{ color: "#64748b" }} />
                      </Grid>
                    </Grid>
                  </CardContent>
                </Card>
              ))}
            </Box>
          ) : (
            <Typography color="textSecondary" sx={{ textAlign: "center", py: 4 }}>
              Aucun canal configuré pour cette campagne
            </Typography>
          )}
        </Box>
      </CardContent>
    </Card>
  );
};

const ShowActions = () => (
  <TopToolbar>
    <ListButton label="Retour" />
    <EditButton label="Modifier" />
  </TopToolbar>
);

const CampaignShowContent = () => {
  const { dateRange, setDateRange } = useDateRange(30);

  return (
    <>
      <CampaignHeader />

      {/* DateRangePicker */}
      <Box sx={{ mb: 3, display: "flex", justifyContent: "flex-end" }}>
        <DateRangePicker value={dateRange} onChange={setDateRange} />
      </Box>

      {/* Charts */}
      <CampaignCharts dateRange={dateRange} />

      {/* Channels List */}
      <ChannelsList />
    </>
  );
};

export const CampaignShow = () => (
  <Show actions={<ShowActions />} title="Détail campagne">
    <Box sx={{ p: 0 }}>
      <CampaignShowContent />
    </Box>
  </Show>
);
