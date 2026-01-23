"use client";

import {
  Show,
  TextField,
  EmailField,
  DateField,
  useRecordContext,
  TopToolbar,
  EditButton,
  DeleteButton,
  ArrayField,
  Datagrid,
  SimpleShowLayout,
} from "react-admin";
import {
  Box,
  Card,
  CardContent,
  Typography,
  Avatar,
  Grid,
  Chip,
  Divider,
} from "@mui/material";
import {
  Email as EmailIcon,
  Phone as PhoneIcon,
  LocationOn as AddressIcon,
  CheckCircle as ActiveIcon,
  Cancel as InactiveIcon,
  CalendarToday as CalendarIcon,
  People as UsersIcon,
  Campaign as CampaignsIcon,
} from "@mui/icons-material";

const InfoItem = ({
  icon,
  label,
  value,
}: {
  icon: React.ReactNode;
  label: string;
  value: React.ReactNode;
}) => (
  <Box sx={{ display: "flex", alignItems: "flex-start", gap: 2, py: 1.5 }}>
    <Box
      sx={{
        width: 40,
        height: 40,
        borderRadius: 2,
        backgroundColor: "#eff6ff",
        display: "flex",
        alignItems: "center",
        justifyContent: "center",
        color: "#2563eb",
        flexShrink: 0,
      }}
    >
      {icon}
    </Box>
    <Box sx={{ flex: 1 }}>
      <Typography
        variant="caption"
        sx={{
          color: "#64748b",
          fontWeight: 600,
          textTransform: "uppercase",
          letterSpacing: "0.05em",
          fontSize: "0.7rem",
        }}
      >
        {label}
      </Typography>
      <Typography variant="body1" sx={{ color: "#1e293b", fontWeight: 500 }}>
        {value || "—"}
      </Typography>
    </Box>
  </Box>
);

const CompanyHeader = () => {
  const record = useRecordContext();
  if (!record) return null;

  const initial = record.name?.charAt(0)?.toUpperCase() || "?";
  const usersCount = record.users?.length || 0;
  const campaignsCount = record.campaigns?.length || 0;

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
      <Box sx={{ display: "flex", alignItems: "center", gap: 3 }}>
        <Avatar
          sx={{
            width: 80,
            height: 80,
            fontSize: "2rem",
            fontWeight: 700,
            backgroundColor: "rgba(255, 255, 255, 0.2)",
            border: "3px solid rgba(255, 255, 255, 0.3)",
          }}
        >
          {initial}
        </Avatar>
        <Box sx={{ flex: 1 }}>
          <Typography variant="h4" sx={{ fontWeight: 700, mb: 0.5 }}>
            {record.name}
          </Typography>
          {record.email && (
            <Typography
              variant="body1"
              sx={{ opacity: 0.9, display: "flex", alignItems: "center", gap: 1 }}
            >
              <EmailIcon sx={{ fontSize: 18 }} />
              {record.email}
            </Typography>
          )}
          <Box sx={{ mt: 1.5, display: "flex", gap: 1, flexWrap: "wrap" }}>
            {record.active ? (
              <Chip
                icon={<ActiveIcon sx={{ color: "white !important" }} />}
                label="Entreprise active"
                size="small"
                sx={{
                  backgroundColor: "rgba(255,255,255,0.2)",
                  color: "white",
                  fontWeight: 500,
                }}
              />
            ) : (
              <Chip
                icon={<InactiveIcon sx={{ color: "white !important" }} />}
                label="Entreprise inactive"
                size="small"
                sx={{
                  backgroundColor: "rgba(255,255,255,0.2)",
                  color: "white",
                  fontWeight: 500,
                }}
              />
            )}
          </Box>
        </Box>
        <Box sx={{ display: "flex", gap: 3 }}>
          <Box sx={{ textAlign: "center" }}>
            <Typography variant="h4" sx={{ fontWeight: 700 }}>
              {usersCount}
            </Typography>
            <Typography variant="body2" sx={{ opacity: 0.8 }}>
              Utilisateurs
            </Typography>
          </Box>
          <Box sx={{ textAlign: "center" }}>
            <Typography variant="h4" sx={{ fontWeight: 700 }}>
              {campaignsCount}
            </Typography>
            <Typography variant="body2" sx={{ opacity: 0.8 }}>
              Campagnes
            </Typography>
          </Box>
        </Box>
      </Box>
    </Box>
  );
};

const CompanyDetails = () => {
  const record = useRecordContext();
  if (!record) return null;

  return (
    <Grid container spacing={3}>
      {/* Informations de contact */}
      <Grid item xs={12} md={6}>
        <Card sx={{ height: "100%" }}>
          <CardContent>
            <Typography variant="h6" sx={{ fontWeight: 600, mb: 2, color: "#0f172a" }}>
              Informations de contact
            </Typography>
            <InfoItem
              icon={<EmailIcon />}
              label="Email"
              value={record.email}
            />
            <Divider sx={{ my: 1 }} />
            <InfoItem
              icon={<PhoneIcon />}
              label="Téléphone"
              value={record.phone}
            />
            <Divider sx={{ my: 1 }} />
            <InfoItem
              icon={<AddressIcon />}
              label="Adresse"
              value={record.address}
            />
          </CardContent>
        </Card>
      </Grid>

      {/* Informations système */}
      <Grid item xs={12} md={6}>
        <Card sx={{ height: "100%" }}>
          <CardContent>
            <Typography variant="h6" sx={{ fontWeight: 600, mb: 2, color: "#0f172a" }}>
              Informations système
            </Typography>
            <InfoItem
              icon={<CalendarIcon />}
              label="Créée le"
              value={
                record.createdAt
                  ? new Date(record.createdAt).toLocaleDateString("fr-FR", {
                      day: "numeric",
                      month: "long",
                      year: "numeric",
                    })
                  : null
              }
            />
            <Divider sx={{ my: 1 }} />
            <InfoItem
              icon={<CalendarIcon />}
              label="Dernière mise à jour"
              value={
                record.updatedAt
                  ? new Date(record.updatedAt).toLocaleDateString("fr-FR", {
                      day: "numeric",
                      month: "long",
                      year: "numeric",
                      hour: "2-digit",
                      minute: "2-digit",
                    })
                  : null
              }
            />
          </CardContent>
        </Card>
      </Grid>

      {/* Liste des utilisateurs */}
      {record.users && record.users.length > 0 && (
        <Grid item xs={12}>
          <Card>
            <CardContent>
              <Box sx={{ display: "flex", alignItems: "center", gap: 1, mb: 2 }}>
                <UsersIcon sx={{ color: "#2563eb" }} />
                <Typography variant="h6" sx={{ fontWeight: 600, color: "#0f172a" }}>
                  Utilisateurs ({record.users.length})
                </Typography>
              </Box>
              <Box sx={{ overflowX: "auto" }}>
                <table style={{ width: "100%", borderCollapse: "collapse" }}>
                  <thead>
                    <tr style={{ backgroundColor: "#f8fafc" }}>
                      <th style={{ padding: "12px 16px", textAlign: "left", fontWeight: 600, color: "#475569", fontSize: "0.75rem", textTransform: "uppercase" }}>
                        Nom
                      </th>
                      <th style={{ padding: "12px 16px", textAlign: "left", fontWeight: 600, color: "#475569", fontSize: "0.75rem", textTransform: "uppercase" }}>
                        Email
                      </th>
                    </tr>
                  </thead>
                  <tbody>
                    {record.users.map((user: string, index: number) => (
                      <tr key={index} style={{ borderBottom: "1px solid #f1f5f9" }}>
                        <td style={{ padding: "12px 16px", color: "#1e293b" }}>
                          {typeof user === "string" ? user : "—"}
                        </td>
                        <td style={{ padding: "12px 16px", color: "#64748b" }}>
                          —
                        </td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </Box>
            </CardContent>
          </Card>
        </Grid>
      )}

      {/* Liste des campagnes */}
      {record.campaigns && record.campaigns.length > 0 && (
        <Grid item xs={12}>
          <Card>
            <CardContent>
              <Box sx={{ display: "flex", alignItems: "center", gap: 1, mb: 2 }}>
                <CampaignsIcon sx={{ color: "#2563eb" }} />
                <Typography variant="h6" sx={{ fontWeight: 600, color: "#0f172a" }}>
                  Campagnes ({record.campaigns.length})
                </Typography>
              </Box>
              <Box sx={{ overflowX: "auto" }}>
                <table style={{ width: "100%", borderCollapse: "collapse" }}>
                  <thead>
                    <tr style={{ backgroundColor: "#f8fafc" }}>
                      <th style={{ padding: "12px 16px", textAlign: "left", fontWeight: 600, color: "#475569", fontSize: "0.75rem", textTransform: "uppercase" }}>
                        Campagne
                      </th>
                    </tr>
                  </thead>
                  <tbody>
                    {record.campaigns.map((campaign: string, index: number) => (
                      <tr key={index} style={{ borderBottom: "1px solid #f1f5f9" }}>
                        <td style={{ padding: "12px 16px", color: "#1e293b" }}>
                          {typeof campaign === "string" ? campaign : "—"}
                        </td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </Box>
            </CardContent>
          </Card>
        </Grid>
      )}
    </Grid>
  );
};

const ShowActions = () => (
  <TopToolbar>
    <EditButton label="Modifier" />
    <DeleteButton label="Supprimer" />
  </TopToolbar>
);

export const CompanyShow = () => (
  <Show actions={<ShowActions />} title="Détail entreprise">
    <Box sx={{ p: 0 }}>
      <CompanyHeader />
      <CompanyDetails />
    </Box>
  </Show>
);
