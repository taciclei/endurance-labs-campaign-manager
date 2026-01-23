"use client";

import { useState, useEffect } from "react";
import { useGetList, Title, Loading, useRedirect, useDataProvider } from "react-admin";
import {
  Box,
  Card,
  CardContent,
  Typography,
  Grid,
  Button,
  Avatar,
} from "@mui/material";
import {
  Campaign as CampaignIcon,
  Share as ChannelIcon,
  Apartment as CompanyIcon,
  TrendingUp as ClicksIcon,
  Visibility as ViewIcon,
  ArrowForward as ArrowIcon,
} from "@mui/icons-material";
import { ClicksLineChart } from "../charts/ClicksLineChart";

interface KPICardProps {
  title: string;
  value: string | number;
  subtitle?: string;
  icon: React.ReactNode;
  color: string;
  onClick?: () => void;
}

const KPICard = ({ title, value, subtitle, icon, color, onClick }: KPICardProps) => (
  <Card
    sx={{
      height: "100%",
      cursor: onClick ? "pointer" : "default",
      transition: "all 0.2s ease",
      "&:hover": onClick
        ? {
            transform: "translateY(-4px)",
            boxShadow: "0 8px 25px rgba(0,0,0,0.1)",
          }
        : {},
    }}
    onClick={onClick}
  >
    <CardContent>
      <Box sx={{ display: "flex", alignItems: "flex-start", justifyContent: "space-between" }}>
        <Box>
          <Typography
            variant="overline"
            sx={{
              color: "#64748b",
              fontWeight: 600,
              letterSpacing: "0.05em",
              fontSize: "0.7rem",
            }}
          >
            {title}
          </Typography>
          <Typography variant="h3" sx={{ fontWeight: 700, color: "#0f172a", my: 1 }}>
            {value}
          </Typography>
          {subtitle && (
            <Typography variant="body2" sx={{ color: "#64748b" }}>
              {subtitle}
            </Typography>
          )}
        </Box>
        <Avatar
          sx={{
            width: 56,
            height: 56,
            backgroundColor: `${color}15`,
            color: color,
          }}
        >
          {icon}
        </Avatar>
      </Box>
    </CardContent>
  </Card>
);

const RecentCampaignCard = ({ campaign, onClick }: { campaign: any; onClick: () => void }) => {
  const statusColors: Record<string, string> = {
    active: "#22c55e",
    paused: "#f59e0b",
    completed: "#64748b",
    draft: "#ef4444",
  };

  return (
    <Card
      sx={{
        cursor: "pointer",
        transition: "all 0.2s ease",
        "&:hover": {
          transform: "translateX(4px)",
          borderLeft: `3px solid #2563eb`,
        },
      }}
      onClick={onClick}
    >
      <CardContent sx={{ py: 2 }}>
        <Box sx={{ display: "flex", alignItems: "center", justifyContent: "space-between" }}>
          <Box>
            <Typography variant="subtitle1" sx={{ fontWeight: 600, color: "#0f172a" }}>
              {campaign.name}
            </Typography>
            <Box sx={{ display: "flex", alignItems: "center", gap: 2, mt: 0.5 }}>
              <Typography variant="body2" sx={{ color: "#64748b" }}>
                {campaign.totalChannels || 0} canaux
              </Typography>
              <Typography variant="body2" sx={{ color: "#64748b" }}>
                •
              </Typography>
              <Typography variant="body2" sx={{ color: "#64748b" }}>
                {campaign.totalClicks || 0} clics
              </Typography>
            </Box>
          </Box>
          <Box sx={{ display: "flex", alignItems: "center", gap: 1 }}>
            <Box
              sx={{
                width: 8,
                height: 8,
                borderRadius: "50%",
                backgroundColor: statusColors[campaign.status] || "#64748b",
              }}
            />
            <Typography
              variant="body2"
              sx={{ color: statusColors[campaign.status] || "#64748b", fontWeight: 500 }}
            >
              {campaign.status}
            </Typography>
          </Box>
        </Box>
      </CardContent>
    </Card>
  );
};

interface DashboardStats {
  totalCampaigns: number;
  activeCampaigns: number;
  totalChannels: number;
  totalClicks: number;
  totalCompanies: number;
  clicksLast7Days: number;
  clicksLast30Days: number;
  clicksGrowthPercentage: number;
  clicksByDay: Array<{ date: string; clicks: number }>;
  topCountries: Array<{ country: string; clicks: number }>;
  topCampaigns: Array<{ campaignId: number; campaignName: string; clicks: number; status: string }>;
}

export const Dashboard = () => {
  const redirect = useRedirect();
  const dataProvider = useDataProvider();
  const [stats, setStats] = useState<DashboardStats | null>(null);
  const [loadingStats, setLoadingStats] = useState(true);

  // Fetch dashboard stats from API
  useEffect(() => {
    const fetchStats = async () => {
      try {
        const { data } = await dataProvider.getOne("dashboard", { id: "stats" });
        setStats(data);
      } catch (error) {
        console.error("Error fetching dashboard stats:", error);
        // Fallback to empty stats
        setStats({
          totalCampaigns: 0,
          activeCampaigns: 0,
          totalChannels: 0,
          totalClicks: 0,
          totalCompanies: 0,
          clicksLast7Days: 0,
          clicksLast30Days: 0,
          clicksGrowthPercentage: 0,
          clicksByDay: [],
          topCountries: [],
          topCampaigns: [],
        });
      } finally {
        setLoadingStats(false);
      }
    };
    fetchStats();
  }, [dataProvider]);

  // Fetch campaigns for recent list
  const {
    data: campaigns,
    total: totalCampaigns,
    isLoading: loadingCampaigns,
  } = useGetList("admin/campaigns", {
    pagination: { page: 1, perPage: 5 },
    sort: { field: "createdAt", order: "DESC" },
  });

  if (loadingCampaigns || loadingStats) {
    return <Loading />;
  }

  // Use stats from API or fallback to campaign-based calculation
  const totalClicks = stats?.totalClicks || campaigns?.reduce((sum, c) => sum + (c.totalClicks || 0), 0) || 0;
  const activeCampaigns = stats?.activeCampaigns || campaigns?.filter((c) => c.status === "active").length || 0;
  const recentCampaigns = campaigns?.slice(0, 5) || [];

  // Use real data from API or fallback to empty
  const clicksOverTime = stats?.clicksByDay || [];

  return (
    <Box>
      <Title title="Dashboard" />

      {/* Header */}
      <Box
        sx={{
          background: "linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%)",
          borderRadius: 4,
          padding: 4,
          color: "white",
          mb: 3,
        }}
      >
        <Typography variant="h4" sx={{ fontWeight: 700, mb: 1 }}>
          Bienvenue sur Endurance Labs Campaign Manager
        </Typography>
        <Typography variant="body1" sx={{ opacity: 0.9 }}>
          Suivez les performances de vos campagnes marketing en temps réel
        </Typography>
      </Box>

      {/* KPI Cards */}
      <Grid container spacing={3} sx={{ mb: 3 }}>
        <Grid item xs={12} sm={6} md={3}>
          <KPICard
            title="Campagnes"
            value={stats?.totalCampaigns || totalCampaigns || 0}
            subtitle={`${activeCampaigns} active${activeCampaigns > 1 ? "s" : ""}`}
            icon={<CampaignIcon />}
            color="#2563eb"
            onClick={() => redirect("/admin/campaigns")}
          />
        </Grid>
        <Grid item xs={12} sm={6} md={3}>
          <KPICard
            title="Canaux"
            value={stats?.totalChannels || 0}
            subtitle="Liens trackés"
            icon={<ChannelIcon />}
            color="#7c3aed"
            onClick={() => redirect("/admin/channels")}
          />
        </Grid>
        <Grid item xs={12} sm={6} md={3}>
          <KPICard
            title="Total clics"
            value={totalClicks.toLocaleString("fr-FR")}
            subtitle={stats?.clicksGrowthPercentage ? `${stats.clicksGrowthPercentage > 0 ? "+" : ""}${stats.clicksGrowthPercentage}% cette semaine` : "Tous temps"}
            icon={<ClicksIcon />}
            color="#059669"
          />
        </Grid>
        <Grid item xs={12} sm={6} md={3}>
          <KPICard
            title="Entreprises"
            value={stats?.totalCompanies || 0}
            subtitle="Clients actifs"
            icon={<CompanyIcon />}
            color="#dc2626"
            onClick={() => redirect("/companies")}
          />
        </Grid>
      </Grid>

      {/* Charts and Recent Activity */}
      <Grid container spacing={3}>
        {/* Clicks Over Time Chart */}
        <Grid item xs={12} md={8}>
          <Card>
            <CardContent>
              <Typography variant="h6" sx={{ fontWeight: 600, mb: 2 }}>
                Évolution des clics (7 derniers jours)
              </Typography>
              <ClicksLineChart data={clicksOverTime} title="" />
            </CardContent>
          </Card>
        </Grid>

        {/* Recent Campaigns */}
        <Grid item xs={12} md={4}>
          <Card sx={{ height: "100%" }}>
            <CardContent>
              <Box sx={{ display: "flex", alignItems: "center", justifyContent: "space-between", mb: 2 }}>
                <Typography variant="h6" sx={{ fontWeight: 600 }}>
                  Campagnes récentes
                </Typography>
                <Button
                  size="small"
                  endIcon={<ArrowIcon />}
                  onClick={() => redirect("/admin/campaigns")}
                  sx={{ textTransform: "none" }}
                >
                  Voir tout
                </Button>
              </Box>
              <Box sx={{ display: "flex", flexDirection: "column", gap: 2 }}>
                {recentCampaigns.length > 0 ? (
                  recentCampaigns.map((campaign) => (
                    <RecentCampaignCard
                      key={campaign.id}
                      campaign={campaign}
                      onClick={() => redirect(`/admin/campaigns/${encodeURIComponent(campaign.id)}/show`)}
                    />
                  ))
                ) : (
                  <Typography variant="body2" sx={{ color: "#64748b", textAlign: "center", py: 4 }}>
                    Aucune campagne pour le moment
                  </Typography>
                )}
              </Box>
            </CardContent>
          </Card>
        </Grid>
      </Grid>
    </Box>
  );
};
