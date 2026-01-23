"use client";

import { Menu, MenuItemLink, useSidebarState } from "react-admin";
import { Box, Typography, Divider } from "@mui/material";
import {
  Dashboard as DashboardIcon,
  RocketLaunch as CampaignIcon,
  Share as ChannelIcon,
  Apartment as CompanyIcon,
  Settings as SettingsIcon,
  AccountCircle as ProfileIcon,
} from "@mui/icons-material";

const menuItemStyles = {
  borderRadius: '10px',
  margin: '4px 12px',
  padding: '12px 16px',
  transition: 'all 0.2s ease',
  '&:hover': {
    backgroundColor: '#f1f5f9',
    transform: 'translateX(4px)',
  },
  '&.RaMenuItemLink-active': {
    backgroundColor: '#eff6ff',
    color: '#2563eb',
    fontWeight: 600,
    '& .MuiSvgIcon-root': {
      color: '#2563eb',
    },
  },
  '& .MuiSvgIcon-root': {
    color: '#64748b',
    fontSize: '1.25rem',
  },
  '& .MuiTypography-root': {
    fontSize: '0.9rem',
  },
};

const SectionLabel = ({ children }: { children: React.ReactNode }) => (
  <Typography
    variant="overline"
    sx={{
      display: 'block',
      color: '#94a3b8',
      fontWeight: 600,
      fontSize: '0.65rem',
      letterSpacing: '0.1em',
      padding: '16px 24px 8px',
      textTransform: 'uppercase',
    }}
  >
    {children}
  </Typography>
);

const CustomMenu = () => {
  const [open] = useSidebarState();

  return (
    <Box
      sx={{
        display: 'flex',
        flexDirection: 'column',
        height: '100%',
        pt: 1,
      }}
    >
      {/* Section principale */}
      <SectionLabel>Principal</SectionLabel>
      <Menu>
        <Menu.DashboardItem
          primaryText="Dashboard"
          leftIcon={<DashboardIcon />}
          sx={menuItemStyles}
        />
      </Menu>

      {/* Section Marketing */}
      <SectionLabel>Marketing</SectionLabel>
      <MenuItemLink
        to="/admin/campaigns"
        primaryText="Campagnes"
        leftIcon={<CampaignIcon />}
        sx={menuItemStyles}
      />
      <MenuItemLink
        to="/admin/channels"
        primaryText="Canaux de diffusion"
        leftIcon={<ChannelIcon />}
        sx={menuItemStyles}
      />

      {/* Section Administration */}
      <SectionLabel>Administration</SectionLabel>
      <MenuItemLink
        to="/companies"
        primaryText="Entreprises"
        leftIcon={<CompanyIcon />}
        sx={menuItemStyles}
      />

      {/* Spacer */}
      <Box sx={{ flexGrow: 1 }} />

      {/* Section Utilisateur en bas */}
      <Divider sx={{ mx: 2, my: 1 }} />
      <Box sx={{ pb: 2 }}>
        <MenuItemLink
          to="/profile"
          primaryText="Mon Profil"
          leftIcon={<ProfileIcon />}
          sx={menuItemStyles}
        />
        <MenuItemLink
          to="/settings"
          primaryText="Paramètres"
          leftIcon={<SettingsIcon />}
          sx={menuItemStyles}
        />
      </Box>
    </Box>
  );
};

export default CustomMenu;
