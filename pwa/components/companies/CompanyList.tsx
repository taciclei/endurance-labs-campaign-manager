"use client";

import {
  List,
  Datagrid,
  TextField,
  EmailField,
  DateField,
  FunctionField,
  useRecordContext,
  SearchInput,
  TopToolbar,
  FilterButton,
  CreateButton,
} from "react-admin";
import { Chip, Box, Typography, Avatar } from "@mui/material";
import {
  CheckCircle as ActiveIcon,
  Cancel as InactiveIcon,
  People as UsersIcon,
  Campaign as CampaignsIcon,
} from "@mui/icons-material";

const StatusField = () => {
  const record = useRecordContext();
  if (!record) return null;

  return record.active ? (
    <Chip
      icon={<ActiveIcon sx={{ fontSize: 16 }} />}
      label="Active"
      color="success"
      size="small"
      sx={{ fontWeight: 500 }}
    />
  ) : (
    <Chip
      icon={<InactiveIcon sx={{ fontSize: 16 }} />}
      label="Inactive"
      color="default"
      size="small"
      sx={{ fontWeight: 500 }}
    />
  );
};

const CompanyNameField = () => {
  const record = useRecordContext();
  if (!record) return null;

  const initial = record.name?.charAt(0)?.toUpperCase() || "?";

  return (
    <Box sx={{ display: "flex", alignItems: "center", gap: 1.5 }}>
      <Avatar
        sx={{
          width: 36,
          height: 36,
          bgcolor: "#2563eb",
          fontSize: "0.875rem",
          fontWeight: 600,
        }}
      >
        {initial}
      </Avatar>
      <Box>
        <Typography variant="body2" sx={{ fontWeight: 600, color: "#0f172a" }}>
          {record.name}
        </Typography>
        {record.email && (
          <Typography variant="caption" sx={{ color: "#64748b" }}>
            {record.email}
          </Typography>
        )}
      </Box>
    </Box>
  );
};

const StatsField = ({ source, icon: Icon, label }: { source: string; icon: React.ElementType; label: string }) => {
  const record = useRecordContext();
  if (!record) return null;

  const count = record[source]?.length || 0;

  return (
    <Box sx={{ display: "flex", alignItems: "center", gap: 0.5 }}>
      <Icon sx={{ fontSize: 18, color: "#64748b" }} />
      <Typography variant="body2" sx={{ fontWeight: 500 }}>
        {count}
      </Typography>
    </Box>
  );
};

const companyFilters = [
  <SearchInput key="search" source="name" alwaysOn placeholder="Rechercher une entreprise..." />,
];

const ListActions = () => (
  <TopToolbar>
    <FilterButton />
    <CreateButton label="Nouvelle entreprise" />
  </TopToolbar>
);

export const CompanyList = () => (
  <List
    perPage={25}
    sort={{ field: "name", order: "ASC" }}
    exporter={false}
    filters={companyFilters}
    actions={<ListActions />}
    title="Entreprises"
  >
    <Datagrid rowClick="show" bulkActionButtons={false}>
      <FunctionField label="Entreprise" render={() => <CompanyNameField />} />
      <TextField source="phone" label="Téléphone" emptyText="—" />
      <FunctionField
        label="Utilisateurs"
        render={() => <StatsField source="users" icon={UsersIcon} label="utilisateurs" />}
      />
      <FunctionField
        label="Campagnes"
        render={() => <StatsField source="campaigns" icon={CampaignsIcon} label="campagnes" />}
      />
      <StatusField />
      <DateField source="createdAt" label="Créée le" />
    </Datagrid>
  </List>
);
