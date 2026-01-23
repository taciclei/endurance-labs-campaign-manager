"use client";

import {
  Show,
  useRecordContext,
  TopToolbar,
  ListButton,
  EditButton,
} from "react-admin";
import {
  Card,
  CardContent,
  Typography,
  Grid,
  Box,
  Chip,
  Avatar,
} from "@mui/material";
import {
  Link as LinkIcon,
  OpenInNew as OpenIcon,
  TrendingUp as TrendingIcon,
  Today as TodayIcon,
  Public as PublicIcon,
} from "@mui/icons-material";
import { ClicksLineChart } from "../charts/ClicksLineChart";
import { GeographyBarChart } from "../charts/GeographyBarChart";
import { DateRangePicker, useDateRange } from "../charts/DateRangePicker";

const ChannelHeader = () => {
  const record = useRecordContext();
  if (!record) return null;

  // Calculate average daily clicks (mock)
  const avgDaily = record.totalClicks ? Math.round(record.totalClicks / 30) : 0;

  return (
    <Box
      sx={{
        background: "linear-gradient(135deg, #7c3aed 0%, #6d28d9 100%)",
        borderRadius: 4,
        padding: 4,
        color: "white",
        mb: 3,
      }}
    >
      <Box sx={{ display: "flex", alignItems: "center", justifyContent: "space-between" }}>
        <Box sx={{ flex: 1 }}>
          <Typography variant="h4" sx={{ fontWeight: 700, mb: 1 }}>
            {record.name}
          </Typography>
          {record.description && (
            <Typography variant="body1" sx={{ opacity: 0.9, mb: 2 }}>
              {record.description}
            </Typography>
          )}
          <Box sx={{ display: "flex", gap: 2, flexWrap: "wrap" }}>
            {record.bitlink && (
              <Chip
                icon={<LinkIcon sx={{ color: "white !important" }} />}
                label={record.bitlink}
                size="small"
                sx={{
                  backgroundColor: "rgba(255,255,255,0.2)",
                  color: "white",
                  fontWeight: 500,
                }}
                onClick={() => window.open(`https://${record.bitlink}`, "_blank")}
              />
            )}
          </Box>
        </Box>
        <Box sx={{ display: "flex", gap: 3 }}>
          <Box sx={{ textAlign: "center" }}>
            <Typography variant="h3" sx={{ fontWeight: 700 }}>
              {(record.totalClicks || 0).toLocaleString("fr-FR")}
            </Typography>
            <Typography variant="body2" sx={{ opacity: 0.8 }}>
              Clics total
            </Typography>
          </Box>
          <Box sx={{ textAlign: "center" }}>
            <Typography variant="h3" sx={{ fontWeight: 700 }}>
              {avgDaily}
            </Typography>
            <Typography variant="body2" sx={{ opacity: 0.8 }}>
              Moy./jour
            </Typography>
          </Box>
        </Box>
      </Box>
    </Box>
  );
};

const KPICard = ({
  icon,
  title,
  value,
  subtitle,
}: {
  icon: React.ReactNode;
  title: string;
  value: string | number;
  subtitle?: string;
}) => (
  <Card>
    <CardContent>
      <Box sx={{ display: "flex", alignItems: "flex-start", gap: 2 }}>
        <Avatar
          sx={{
            width: 48,
            height: 48,
            backgroundColor: "#eff6ff",
            color: "#2563eb",
          }}
        >
          {icon}
        </Avatar>
        <Box>
          <Typography
            variant="overline"
            sx={{
              color: "#64748b",
              fontWeight: 600,
              letterSpacing: "0.05em",
              fontSize: "0.65rem",
            }}
          >
            {title}
          </Typography>
          <Typography variant="h5" sx={{ fontWeight: 700, color: "#0f172a" }}>
            {value}
          </Typography>
          {subtitle && (
            <Typography variant="body2" sx={{ color: "#64748b" }}>
              {subtitle}
            </Typography>
          )}
        </Box>
      </Box>
    </CardContent>
  </Card>
);

const ChannelCharts = ({ dateRange }: { dateRange: { startDate: Date; endDate: Date } }) => {
  const channel = useRecordContext();

  // Mock data for demonstration - replace with real API calls filtered by dateRange
  const clicksData = [
    { date: "2026-01-10", clicks: 12 },
    { date: "2026-01-11", clicks: 18 },
    { date: "2026-01-12", clicks: 15 },
    { date: "2026-01-13", clicks: 22 },
    { date: "2026-01-14", clicks: 28 },
    { date: "2026-01-15", clicks: 24 },
    { date: "2026-01-16", clicks: 19 },
  ];

  const geoData = [
    { country: "France", clicks: 85 },
    { country: "États-Unis", clicks: 42 },
    { country: "Canada", clicks: 28 },
    { country: "Belgique", clicks: 18 },
    { country: "Suisse", clicks: 12 },
  ];

  return (
    <Grid container spacing={3} sx={{ mb: 3 }}>
      <Grid item xs={12} md={6}>
        <Card sx={{ height: "100%" }}>
          <CardContent>
            <ClicksLineChart data={clicksData} title="Évolution des clics" />
          </CardContent>
        </Card>
      </Grid>
      <Grid item xs={12} md={6}>
        <Card sx={{ height: "100%" }}>
          <CardContent>
            <GeographyBarChart data={geoData} title="Top pays" />
          </CardContent>
        </Card>
      </Grid>
    </Grid>
  );
};

const ChannelDetails = () => {
  const record = useRecordContext();
  if (!record) return null;

  return (
    <Card>
      <CardContent>
        <Typography variant="h6" sx={{ fontWeight: 600, mb: 2 }}>
          Informations du canal
        </Typography>
        <Grid container spacing={2}>
          <Grid item xs={12} md={6}>
            <Box sx={{ mb: 2 }}>
              <Typography
                variant="overline"
                sx={{
                  color: "#64748b",
                  fontWeight: 600,
                  fontSize: "0.65rem",
                }}
              >
                URL cible
              </Typography>
              <Box sx={{ display: "flex", alignItems: "center", gap: 1 }}>
                <Typography
                  variant="body1"
                  sx={{
                    color: "#0f172a",
                    wordBreak: "break-all",
                  }}
                >
                  {record.targetUrl || "—"}
                </Typography>
                {record.targetUrl && (
                  <OpenIcon
                    sx={{
                      color: "#64748b",
                      fontSize: 18,
                      cursor: "pointer",
                      "&:hover": { color: "#2563eb" },
                    }}
                    onClick={() => window.open(record.targetUrl, "_blank")}
                  />
                )}
              </Box>
            </Box>
          </Grid>
          <Grid item xs={12} md={6}>
            <Box sx={{ mb: 2 }}>
              <Typography
                variant="overline"
                sx={{
                  color: "#64748b",
                  fontWeight: 600,
                  fontSize: "0.65rem",
                }}
              >
                Bitlink
              </Typography>
              <Box sx={{ display: "flex", alignItems: "center", gap: 1 }}>
                <Typography variant="body1" sx={{ color: "#0f172a" }}>
                  {record.bitlink || "—"}
                </Typography>
                {record.bitlink && (
                  <OpenIcon
                    sx={{
                      color: "#64748b",
                      fontSize: 18,
                      cursor: "pointer",
                      "&:hover": { color: "#2563eb" },
                    }}
                    onClick={() => window.open(`https://${record.bitlink}`, "_blank")}
                  />
                )}
              </Box>
            </Box>
          </Grid>
          <Grid item xs={12} md={6}>
            <Box sx={{ mb: 2 }}>
              <Typography
                variant="overline"
                sx={{
                  color: "#64748b",
                  fontWeight: 600,
                  fontSize: "0.65rem",
                }}
              >
                Créé le
              </Typography>
              <Typography variant="body1" sx={{ color: "#0f172a" }}>
                {record.createdAt
                  ? new Date(record.createdAt).toLocaleDateString("fr-FR", {
                      day: "numeric",
                      month: "long",
                      year: "numeric",
                    })
                  : "—"}
              </Typography>
            </Box>
          </Grid>
          <Grid item xs={12} md={6}>
            <Box sx={{ mb: 2 }}>
              <Typography
                variant="overline"
                sx={{
                  color: "#64748b",
                  fontWeight: 600,
                  fontSize: "0.65rem",
                }}
              >
                Dernière mise à jour
              </Typography>
              <Typography variant="body1" sx={{ color: "#0f172a" }}>
                {record.updatedAt
                  ? new Date(record.updatedAt).toLocaleDateString("fr-FR", {
                      day: "numeric",
                      month: "long",
                      year: "numeric",
                      hour: "2-digit",
                      minute: "2-digit",
                    })
                  : "—"}
              </Typography>
            </Box>
          </Grid>
        </Grid>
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

const ChannelShowContent = () => {
  const record = useRecordContext();
  const { dateRange, setDateRange } = useDateRange(30);

  if (!record) return null;

  // Calculate KPIs
  const avgDaily = record.totalClicks ? Math.round(record.totalClicks / 30) : 0;
  const periodClicks = record.totalClicks || 0; // In production, this would be filtered by dateRange

  return (
    <>
      <ChannelHeader />

      {/* DateRangePicker */}
      <Box sx={{ mb: 3, display: "flex", justifyContent: "flex-end" }}>
        <DateRangePicker value={dateRange} onChange={setDateRange} />
      </Box>

      {/* KPI Cards */}
      <Grid container spacing={3} sx={{ mb: 3 }}>
        <Grid item xs={12} sm={6} md={3}>
          <KPICard
            icon={<TrendingIcon />}
            title="Total clics"
            value={(record.totalClicks || 0).toLocaleString("fr-FR")}
            subtitle="Depuis la création"
          />
        </Grid>
        <Grid item xs={12} sm={6} md={3}>
          <KPICard
            icon={<TodayIcon />}
            title="Clics (période)"
            value={periodClicks.toLocaleString("fr-FR")}
            subtitle="Période sélectionnée"
          />
        </Grid>
        <Grid item xs={12} sm={6} md={3}>
          <KPICard
            icon={<TrendingIcon />}
            title="Moyenne/jour"
            value={avgDaily}
            subtitle="Sur 30 jours"
          />
        </Grid>
        <Grid item xs={12} sm={6} md={3}>
          <KPICard
            icon={<PublicIcon />}
            title="Top pays"
            value="France"
            subtitle="Principal"
          />
        </Grid>
      </Grid>

      {/* Charts */}
      <ChannelCharts dateRange={dateRange} />

      {/* Details */}
      <ChannelDetails />
    </>
  );
};

export const ChannelShow = () => (
  <Show actions={<ShowActions />} title="Détail canal">
    <Box sx={{ p: 0 }}>
      <ChannelShowContent />
    </Box>
  </Show>
);
