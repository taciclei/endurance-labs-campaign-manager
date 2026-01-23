"use client";

import { useState, useEffect } from "react";
import {
  useDataProvider,
  useNotify,
  Title,
} from "react-admin";
import {
  Box,
  Card,
  CardContent,
  Typography,
  TextField,
  Switch,
  FormControlLabel,
  Button,
  Grid,
  Divider,
  Alert,
  CircularProgress,
  InputAdornment,
  IconButton,
} from "@mui/material";
import {
  Business as IdentityIcon,
  Api as ApiIcon,
  Build as MaintenanceIcon,
  Save as SaveIcon,
  Visibility,
  VisibilityOff,
  CheckCircle as CheckIcon,
  Cancel as NoIcon,
} from "@mui/icons-material";

interface Settings {
  id: number;
  instanceName: string;
  instanceUrl: string | null;
  instanceLogo: string | null;
  hasBitlyApiKey: boolean;
  hasBrevoApiKey: boolean;
  maintenanceMode: boolean;
  maintenanceMessage: string | null;
  updatedAt: string;
}

const SectionHeader = ({
  icon,
  title,
  description,
}: {
  icon: React.ReactNode;
  title: string;
  description: string;
}) => (
  <Box sx={{ display: "flex", alignItems: "flex-start", gap: 2, mb: 3 }}>
    <Box
      sx={{
        width: 48,
        height: 48,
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
    <Box>
      <Typography variant="h6" sx={{ fontWeight: 600, color: "#0f172a" }}>
        {title}
      </Typography>
      <Typography variant="body2" sx={{ color: "#64748b" }}>
        {description}
      </Typography>
    </Box>
  </Box>
);

const ApiKeyStatus = ({ hasKey, label }: { hasKey: boolean; label: string }) => (
  <Box sx={{ display: "flex", alignItems: "center", gap: 1, mb: 1 }}>
    {hasKey ? (
      <CheckIcon sx={{ color: "#22c55e", fontSize: 20 }} />
    ) : (
      <NoIcon sx={{ color: "#ef4444", fontSize: 20 }} />
    )}
    <Typography variant="body2" sx={{ color: hasKey ? "#22c55e" : "#ef4444" }}>
      {label}: {hasKey ? "Configurée" : "Non configurée"}
    </Typography>
  </Box>
);

export const SettingsPage = () => {
  const dataProvider = useDataProvider();
  const notify = useNotify();

  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [settings, setSettings] = useState<Settings | null>(null);
  const [error, setError] = useState<string | null>(null);

  // Form state
  const [instanceName, setInstanceName] = useState("");
  const [instanceUrl, setInstanceUrl] = useState("");
  const [instanceLogo, setInstanceLogo] = useState("");
  const [bitlyApiKey, setBitlyApiKey] = useState("");
  const [brevoApiKey, setBrevoApiKey] = useState("");
  const [maintenanceMode, setMaintenanceMode] = useState(false);
  const [maintenanceMessage, setMaintenanceMessage] = useState("");

  // Password visibility
  const [showBitlyKey, setShowBitlyKey] = useState(false);
  const [showBrevoKey, setShowBrevoKey] = useState(false);

  useEffect(() => {
    loadSettings();
  }, []);

  const loadSettings = async () => {
    try {
      setLoading(true);
      // Settings is a singleton, usually id=1
      const { data } = await dataProvider.getOne("settings", { id: 1 });
      setSettings(data);
      setInstanceName(data.instanceName || "");
      setInstanceUrl(data.instanceUrl || "");
      setInstanceLogo(data.instanceLogo || "");
      setMaintenanceMode(data.maintenanceMode || false);
      setMaintenanceMessage(data.maintenanceMessage || "");
      setError(null);
    } catch (err: any) {
      setError("Impossible de charger les paramètres. Vérifiez vos permissions.");
      console.error("Error loading settings:", err);
    } finally {
      setLoading(false);
    }
  };

  const handleSave = async () => {
    try {
      setSaving(true);

      const updateData: Record<string, any> = {
        instanceName,
        instanceUrl: instanceUrl || null,
        instanceLogo: instanceLogo || null,
        maintenanceMode,
        maintenanceMessage: maintenanceMessage || null,
      };

      // Only send API keys if they were changed (not empty)
      if (bitlyApiKey) {
        updateData.bitlyApiKey = bitlyApiKey;
      }
      if (brevoApiKey) {
        updateData.brevoApiKey = brevoApiKey;
      }

      await dataProvider.update("settings", {
        id: 1,
        data: updateData,
        previousData: settings,
      });

      // Clear sensitive fields after save
      setBitlyApiKey("");
      setBrevoApiKey("");

      notify("Paramètres enregistrés avec succès", { type: "success" });
      loadSettings(); // Reload to get updated hasBitlyApiKey/hasBrevoApiKey
    } catch (err: any) {
      notify("Erreur lors de l'enregistrement des paramètres", { type: "error" });
      console.error("Error saving settings:", err);
    } finally {
      setSaving(false);
    }
  };

  if (loading) {
    return (
      <Box sx={{ display: "flex", justifyContent: "center", alignItems: "center", minHeight: 400 }}>
        <CircularProgress />
      </Box>
    );
  }

  if (error) {
    return (
      <Box sx={{ p: 3 }}>
        <Alert severity="error">{error}</Alert>
      </Box>
    );
  }

  return (
    <Box sx={{ p: 0 }}>
      <Title title="Paramètres" />

      {/* Header */}
      <Box
        sx={{
          background: "linear-gradient(135deg, #475569 0%, #334155 100%)",
          borderRadius: 4,
          padding: 4,
          color: "white",
          mb: 3,
        }}
      >
        <Typography variant="h4" sx={{ fontWeight: 700, mb: 1 }}>
          Configuration de la plateforme
        </Typography>
        <Typography variant="body1" sx={{ opacity: 0.9 }}>
          Gérez les paramètres globaux de Endurance Labs Campaign Manager
        </Typography>
        {settings?.updatedAt && (
          <Typography variant="body2" sx={{ opacity: 0.7, mt: 1 }}>
            Dernière mise à jour:{" "}
            {new Date(settings.updatedAt).toLocaleDateString("fr-FR", {
              day: "numeric",
              month: "long",
              year: "numeric",
              hour: "2-digit",
              minute: "2-digit",
            })}
          </Typography>
        )}
      </Box>

      <Grid container spacing={3}>
        {/* Identité */}
        <Grid item xs={12} md={6}>
          <Card sx={{ height: "100%" }}>
            <CardContent>
              <SectionHeader
                icon={<IdentityIcon />}
                title="Identité"
                description="Personnalisez l'apparence de votre plateforme"
              />
              <TextField
                fullWidth
                label="Nom de l'instance"
                value={instanceName}
                onChange={(e) => setInstanceName(e.target.value)}
                margin="normal"
                helperText="Nom affiché dans l'interface"
              />
              <TextField
                fullWidth
                label="URL de l'instance"
                value={instanceUrl}
                onChange={(e) => setInstanceUrl(e.target.value)}
                margin="normal"
                placeholder="https://campaign-manager.example.com"
                helperText="URL publique de la plateforme"
              />
              <TextField
                fullWidth
                label="URL du logo"
                value={instanceLogo}
                onChange={(e) => setInstanceLogo(e.target.value)}
                margin="normal"
                placeholder="https://example.com/logo.png"
                helperText="URL de l'image du logo"
              />
            </CardContent>
          </Card>
        </Grid>

        {/* Connecteurs API */}
        <Grid item xs={12} md={6}>
          <Card sx={{ height: "100%" }}>
            <CardContent>
              <SectionHeader
                icon={<ApiIcon />}
                title="Connecteurs API"
                description="Configurez les intégrations externes"
              />

              <Box sx={{ mb: 2 }}>
                <ApiKeyStatus hasKey={settings?.hasBitlyApiKey || false} label="Clé API Bitly" />
                <ApiKeyStatus hasKey={settings?.hasBrevoApiKey || false} label="Clé API Brevo" />
              </Box>

              <Divider sx={{ my: 2 }} />

              <TextField
                fullWidth
                label="Nouvelle clé API Bitly"
                type={showBitlyKey ? "text" : "password"}
                value={bitlyApiKey}
                onChange={(e) => setBitlyApiKey(e.target.value)}
                margin="normal"
                placeholder="Laisser vide pour ne pas modifier"
                helperText="Clé API du compte Bitly Master"
                InputProps={{
                  endAdornment: (
                    <InputAdornment position="end">
                      <IconButton
                        onClick={() => setShowBitlyKey(!showBitlyKey)}
                        edge="end"
                      >
                        {showBitlyKey ? <VisibilityOff /> : <Visibility />}
                      </IconButton>
                    </InputAdornment>
                  ),
                }}
              />
              <TextField
                fullWidth
                label="Nouvelle clé API Brevo"
                type={showBrevoKey ? "text" : "password"}
                value={brevoApiKey}
                onChange={(e) => setBrevoApiKey(e.target.value)}
                margin="normal"
                placeholder="Laisser vide pour ne pas modifier"
                helperText="Clé API pour les emails transactionnels"
                InputProps={{
                  endAdornment: (
                    <InputAdornment position="end">
                      <IconButton
                        onClick={() => setShowBrevoKey(!showBrevoKey)}
                        edge="end"
                      >
                        {showBrevoKey ? <VisibilityOff /> : <Visibility />}
                      </IconButton>
                    </InputAdornment>
                  ),
                }}
              />
            </CardContent>
          </Card>
        </Grid>

        {/* Mode Maintenance */}
        <Grid item xs={12}>
          <Card>
            <CardContent>
              <SectionHeader
                icon={<MaintenanceIcon />}
                title="Mode Maintenance"
                description="Activez le mode maintenance pour bloquer l'accès aux utilisateurs"
              />

              <Box sx={{ display: "flex", alignItems: "center", gap: 2, mb: 2 }}>
                <FormControlLabel
                  control={
                    <Switch
                      checked={maintenanceMode}
                      onChange={(e) => setMaintenanceMode(e.target.checked)}
                      color="warning"
                    />
                  }
                  label={
                    <Typography sx={{ fontWeight: 500 }}>
                      {maintenanceMode ? "Mode maintenance activé" : "Plateforme en ligne"}
                    </Typography>
                  }
                />
                {maintenanceMode && (
                  <Alert severity="warning" sx={{ flex: 1 }}>
                    Attention : les utilisateurs ne pourront plus accéder à la plateforme
                  </Alert>
                )}
              </Box>

              {maintenanceMode && (
                <TextField
                  fullWidth
                  label="Message de maintenance"
                  value={maintenanceMessage}
                  onChange={(e) => setMaintenanceMessage(e.target.value)}
                  margin="normal"
                  multiline
                  rows={3}
                  placeholder="La plateforme est actuellement en maintenance. Veuillez réessayer ultérieurement."
                  helperText="Message affiché aux utilisateurs pendant la maintenance"
                />
              )}
            </CardContent>
          </Card>
        </Grid>
      </Grid>

      {/* Save Button */}
      <Box sx={{ mt: 3, display: "flex", justifyContent: "flex-end" }}>
        <Button
          variant="contained"
          size="large"
          startIcon={saving ? <CircularProgress size={20} color="inherit" /> : <SaveIcon />}
          onClick={handleSave}
          disabled={saving}
          sx={{
            px: 4,
            py: 1.5,
            borderRadius: 2,
            textTransform: "none",
            fontWeight: 600,
          }}
        >
          {saving ? "Enregistrement..." : "Enregistrer les paramètres"}
        </Button>
      </Box>
    </Box>
  );
};
