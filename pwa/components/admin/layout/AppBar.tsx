"use client";

import { AppBar, TitlePortal, UserMenu, useGetIdentity } from "react-admin";
import { Box, Typography, Avatar } from "@mui/material";
import Logo from "../Logo";
import Logout from "./Logout";

const CustomUserMenu = () => {
  const { data: identity } = useGetIdentity();

  const fullName = identity?.fullName || 'Utilisateur';
  const email = identity?.email || '';
  const initial = fullName.charAt(0).toUpperCase();

  return (
    <UserMenu icon={
      <Box sx={{ display: 'flex', alignItems: 'center', gap: 1 }}>
        <Avatar sx={{ width: 32, height: 32, bgcolor: '#3b82f6' }}>
          {initial}
        </Avatar>
        <Box sx={{ display: { xs: 'none', md: 'block' }, textAlign: 'left' }}>
          <Typography variant="body2" sx={{ fontWeight: 500, color: '#1e293b', lineHeight: 1.2 }}>
            {fullName}
          </Typography>
          {email && (
            <Typography variant="caption" sx={{ color: '#64748b' }}>
              {email}
            </Typography>
          )}
        </Box>
      </Box>
    }>
      <Logout />
    </UserMenu>
  );
};

const CustomAppBar = () => (
  <AppBar
    sx={{
      backgroundColor: '#ffffff',
      color: '#1e293b',
      boxShadow: '0 1px 3px 0 rgb(0 0 0 / 0.1)',
      '& .RaAppBar-toolbar': {
        minHeight: '64px',
      },
    }}
    userMenu={<CustomUserMenu />}
  >
    <Box sx={{ flex: 1, display: 'flex', alignItems: 'center' }}>
      <Logo />
    </Box>
    <TitlePortal />
  </AppBar>
);

export default CustomAppBar;
