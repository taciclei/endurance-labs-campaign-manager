"use client";

import { useGetIdentity, Title } from "react-admin";
import {
  Box,
  Card,
  CardContent,
  Typography,
  Avatar,
  Grid,
  Divider,
  Chip,
} from "@mui/material";
import {
  Email as EmailIcon,
  Person as PersonIcon,
  Business as BusinessIcon,
  Security as SecurityIcon,
  CalendarToday as CalendarIcon,
  Badge as BadgeIcon,
} from "@mui/icons-material";

const ProfileInfoItem = ({
  icon,
  label,
  value,
}: {
  icon: React.ReactNode;
  label: string;
  value: string | React.ReactNode;
}) => (
  <Box className="profile-info-item">
    <Box className="profile-info-icon">{icon}</Box>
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
        {value}
      </Typography>
    </Box>
  </Box>
);

export const ProfilePage = () => {
  const { data: identity, isLoading } = useGetIdentity();

  if (isLoading) {
    return (
      <Box sx={{ p: 3 }}>
        <Typography>Chargement...</Typography>
      </Box>
    );
  }

  const fullName = identity?.fullName || "Utilisateur";
  const email = identity?.email || "";
  const initial = fullName.charAt(0).toUpperCase();

  return (
    <Box>
      <Title title="Mon Profil" />

      {/* Header avec avatar */}
      <Box className="profile-header">
        <Box sx={{ display: "flex", alignItems: "center", gap: 3 }}>
          <Avatar className="profile-avatar">{initial}</Avatar>
          <Box>
            <Typography variant="h4" sx={{ fontWeight: 700, mb: 0.5 }}>
              {fullName}
            </Typography>
            <Typography
              variant="body1"
              sx={{ opacity: 0.9, display: "flex", alignItems: "center", gap: 1 }}
            >
              <EmailIcon sx={{ fontSize: 18 }} />
              {email}
            </Typography>
            <Box sx={{ mt: 1.5, display: "flex", gap: 1 }}>
              <Chip
                label="Administrateur"
                size="small"
                sx={{
                  backgroundColor: "rgba(255,255,255,0.2)",
                  color: "white",
                  fontWeight: 500,
                }}
              />
            </Box>
          </Box>
        </Box>
      </Box>

      <Grid container spacing={3}>
        {/* Informations personnelles */}
        <Grid item xs={12} md={6}>
          <Card className="profile-card">
            <CardContent>
              <Typography
                variant="h6"
                sx={{ fontWeight: 600, mb: 2, color: "#0f172a" }}
              >
                Informations personnelles
              </Typography>
              <ProfileInfoItem
                icon={<PersonIcon />}
                label="Nom complet"
                value={fullName}
              />
              <ProfileInfoItem
                icon={<EmailIcon />}
                label="Adresse email"
                value={email}
              />
              <ProfileInfoItem
                icon={<BadgeIcon />}
                label="Identifiant"
                value={identity?.id || "N/A"}
              />
            </CardContent>
          </Card>
        </Grid>

        {/* Informations du compte */}
        <Grid item xs={12} md={6}>
          <Card className="profile-card">
            <CardContent>
              <Typography
                variant="h6"
                sx={{ fontWeight: 600, mb: 2, color: "#0f172a" }}
              >
                Informations du compte
              </Typography>
              <ProfileInfoItem
                icon={<BusinessIcon />}
                label="Entreprise"
                value="CyberSecure Inc."
              />
              <ProfileInfoItem
                icon={<SecurityIcon />}
                label="Rôle"
                value={
                  <Chip
                    label="Super Administrateur"
                    size="small"
                    color="primary"
                    sx={{ fontWeight: 500 }}
                  />
                }
              />
              <ProfileInfoItem
                icon={<CalendarIcon />}
                label="Membre depuis"
                value="Janvier 2026"
              />
            </CardContent>
          </Card>
        </Grid>

        {/* Sécurité */}
        <Grid item xs={12}>
          <Card className="profile-card">
            <CardContent>
              <Typography
                variant="h6"
                sx={{ fontWeight: 600, mb: 2, color: "#0f172a" }}
              >
                Sécurité
              </Typography>
              <Grid container spacing={3}>
                <Grid item xs={12} md={4}>
                  <Box
                    sx={{
                      p: 2,
                      borderRadius: 2,
                      backgroundColor: "#f0fdf4",
                      border: "1px solid #bbf7d0",
                    }}
                  >
                    <Typography
                      variant="body2"
                      sx={{ color: "#166534", fontWeight: 600 }}
                    >
                      Authentification
                    </Typography>
                    <Typography variant="caption" sx={{ color: "#15803d" }}>
                      Connecté via Keycloak SSO
                    </Typography>
                  </Box>
                </Grid>
                <Grid item xs={12} md={4}>
                  <Box
                    sx={{
                      p: 2,
                      borderRadius: 2,
                      backgroundColor: "#fef3c7",
                      border: "1px solid #fde68a",
                    }}
                  >
                    <Typography
                      variant="body2"
                      sx={{ color: "#92400e", fontWeight: 600 }}
                    >
                      2FA
                    </Typography>
                    <Typography variant="caption" sx={{ color: "#a16207" }}>
                      Non activé
                    </Typography>
                  </Box>
                </Grid>
                <Grid item xs={12} md={4}>
                  <Box
                    sx={{
                      p: 2,
                      borderRadius: 2,
                      backgroundColor: "#eff6ff",
                      border: "1px solid #bfdbfe",
                    }}
                  >
                    <Typography
                      variant="body2"
                      sx={{ color: "#1e40af", fontWeight: 600 }}
                    >
                      Dernière connexion
                    </Typography>
                    <Typography variant="caption" sx={{ color: "#1d4ed8" }}>
                      Aujourd'hui à {new Date().toLocaleTimeString("fr-FR", { hour: "2-digit", minute: "2-digit" })}
                    </Typography>
                  </Box>
                </Grid>
              </Grid>
            </CardContent>
          </Card>
        </Grid>
      </Grid>
    </Box>
  );
};

export default ProfilePage;
